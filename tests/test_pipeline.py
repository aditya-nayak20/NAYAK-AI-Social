import unittest
from ai_engine.orchestrator.pipeline import plan_job

class PipelineTests(unittest.TestCase):
    def test_plan_is_review_first(self):
        result = plan_job("Original technology facts", "shorts")
        self.assertFalse(result["publishing_enabled"])
        self.assertEqual(result["status"], "awaiting_review")
    def test_reject_invalid_format(self):
        with self.assertRaises(ValueError):
            plan_job("topic", "invalid")

if __name__ == "__main__":
    unittest.main()
