"""Offline SQL join fixtures; never contacts providers or modifies a live database."""
import sqlite3
from pathlib import Path
import unittest

ROOT=Path(__file__).resolve().parents[2]
API=(ROOT/'backend/php/api/planning/handoffs.php').read_text()
SQL=API.split("<<<'SQL'\n",1)[1].split("\nSQL;",1)[0]

class TraceTests(unittest.TestCase):
    def setUp(self):
        self.db=sqlite3.connect(':memory:')
        self.addCleanup(self.db.close)
        self.db.row_factory=sqlite3.Row
        self.db.executescript("""
        CREATE TABLE projects(id INTEGER PRIMARY KEY,title TEXT);
        CREATE TABLE editorial_plans(id INTEGER PRIMARY KEY,project_id INTEGER,topic TEXT,format_type TEXT,language TEXT,status TEXT,updated_at TEXT,planner_task_id INTEGER);
        CREATE TABLE orchestrator_tasks(id INTEGER PRIMARY KEY,project_id INTEGER,agent TEXT,status TEXT,updated_at TEXT);
        CREATE TABLE orchestrator_task_handoffs(source_task_id INTEGER PRIMARY KEY,child_task_id INTEGER UNIQUE,child_agent TEXT);
        INSERT INTO projects VALUES(1,'one'),(2,'two');
        INSERT INTO editorial_plans VALUES(1,1,'topic','shorts','Hindi','approved','now',10),(2,1,'pending','long','English','pending','now',NULL);
        INSERT INTO orchestrator_tasks VALUES(10,1,'planner','awaiting_review','now'),(11,1,'script','queued','now'),(12,1,'seo','queued','now'),(13,2,'script','queued','now');
        INSERT INTO orchestrator_task_handoffs VALUES(10,11,'script'),(11,12,'seo');
        """)
    def plan(self):
        return {r['id']:dict(r) for r in self.db.execute(SQL)}
    def test_links_and_pending(self):
        rows=self.plan()
        self.assertEqual([rows[1][k] for k in ('planner_id','script_id','seo_id')],[10,11,12])
        self.assertIsNone(rows[2]['planner_id'])
    def test_wrong_project_is_not_exposed(self):
        self.db.execute('UPDATE orchestrator_task_handoffs SET child_task_id=13 WHERE source_task_id=10')
        row=self.plan()[1]
        self.assertEqual(row['expected_script_id'],13)
        self.assertIsNone(row['script_id'])
        self.assertIsNone(row['seo_id'])
    def test_wrong_agent_is_not_exposed(self):
        self.db.execute("UPDATE orchestrator_task_handoffs SET child_agent='seo' WHERE source_task_id=10")
        self.assertIsNone(self.plan()[1]['script_id'])
    def test_unrelated_task_not_inferred(self):
        self.db.execute('DELETE FROM orchestrator_task_handoffs WHERE source_task_id=10')
        self.assertIsNone(self.plan()[1]['script_id'])
    def test_read_only_contract(self):
        self.assertIn("require_write_token();",API)
        self.assertIn("'publishing_enabled'=>false",API)
        self.assertTrue(SQL.startswith('SELECT '))
        self.assertIn('LIMIT 100',SQL)

if __name__=='__main__':
    unittest.main()
