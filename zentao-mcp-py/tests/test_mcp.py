#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Unit tests for zentao-mcp-py (stdlib unittest only)."""
import hashlib
import hmac
import importlib.util
import io
import json
import os
import sys
import unittest
from unittest import mock

MCP_PATH = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'mcp.py')


def load_mcp():
    spec = importlib.util.spec_from_file_location('zentao_mcp', MCP_PATH)
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod


class TestZentaoMcp(unittest.TestCase):
    def setUp(self):
        self.mcp = load_mcp()

    def test_v2_signature_vector(self):
        secret = 'mcp-test-secret-0123456789abcdef'
        body = b'a=1&b=2'
        canon = self.mcp.canonical_query({'b': '2', 'a': '1', 'token': 'ignored', 'm': 'mcp'})
        self.assertEqual(canon, 'a=1&b=2')
        sig = self.mcp.build_v2_signature(secret, 'post', 'CreateTask', canon, body, 1700000000, 'abcd' * 8)
        expected_sts = 'POST\ncreatetask\na=1&b=2\n' + hashlib.sha256(body).hexdigest() + '\n1700000000\n' + ('abcd' * 8)
        expected_sig = hmac.new(secret.encode('utf-8'), expected_sts.encode('utf-8'), hashlib.sha256).hexdigest()
        self.assertEqual(sig, expected_sig)

    def test_missing_schema_fields_added(self):
        tools = {t['name']: t for t in self.mcp.TOOLS}
        self.assertEqual(len(tools), 68)
        self.assertIn('parent', tools['zentao_create_task']['inputSchema']['properties'])
        self.assertIn('keywords', tools['zentao_create_bug']['inputSchema']['properties'])
        self.assertIn('duplicateBug', tools['zentao_resolve_bug']['inputSchema']['properties'])

    def test_update_testcase_stage_serialization(self):
        captured = {}

        def fake_call(method, params=None, post=None, force_post=False):
            captured['method'] = method
            captured['post'] = post
            return {'code': 0}

        with mock.patch.object(self.mcp, 'ACCOUNT_DEFAULT', 'devuser'), \
             mock.patch.object(self.mcp, 'zt_call', side_effect=fake_call):
            self.mcp.zt_tool_result('zentao_update_testcase', {'caseID': 7, 'stage': ['unittest', 'functional']})

        self.assertEqual(captured['method'], 'updateTestcase')
        self.assertEqual(captured['post']['stage'], 'unittest,functional')

    def test_delete_tools_force_post(self):
        calls = []

        def fake_call(method, params=None, post=None, force_post=False):
            calls.append((method, force_post))
            return {'code': 0}

        with mock.patch.object(self.mcp, 'ACCOUNT_DEFAULT', 'devuser'), \
             mock.patch.object(self.mcp, 'zt_call', side_effect=fake_call):
            self.mcp.zt_tool_result('zentao_delete_task', {'taskID': 1, 'confirm': 'yes'})
            self.mcp.zt_tool_result('zentao_delete_effort', {'estimateID': 2})
            self.mcp.zt_tool_result('zentao_unlink_project_story', {'projectID': 3, 'storyID': 4})

        self.assertEqual(calls, [
            ('deleteTask', True),
            ('deleteEffort', True),
            ('unlinkProjectStory', True),
        ])

    def test_git_commits_rejects_bad_since_hash(self):
        with self.assertRaises(RuntimeError):
            self.mcp.zt_git_commits(os.path.dirname(MCP_PATH), since_hash='--exec=id')

    def test_handle_request_marks_api_error_and_validates_params(self):
        out = io.StringIO()
        with mock.patch.object(sys, 'stdout', out), \
             mock.patch.object(self.mcp, 'zt_tool_result', return_value={'code': 403, 'msg': 'PERMISSION_DENIED'}):
            self.mcp.handle_request({'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {'name': 'zentao_get_task', 'arguments': {'taskID': 1}}})
        resp = json.loads(out.getvalue().strip())
        self.assertTrue(resp['result'].get('isError'))

        out2 = io.StringIO()
        with mock.patch.object(sys, 'stdout', out2):
            self.mcp.handle_request({'jsonrpc': '2.0', 'id': 2, 'method': 'tools/call', 'params': 'bad'})
        resp2 = json.loads(out2.getvalue().strip())
        self.assertEqual(resp2['error']['code'], -32602)


if __name__ == '__main__':
    unittest.main()
