# Phase 103 — Item-Level Approval Navigation

Approval Center links from Phase 102 include project ID, review kind and item ID. After the operator clicks **Inspect video pipeline**, the existing Pipeline Monitor checks the requested project and searches rendered review cards by exact numeric IDs. Scene and generated-image requests highlight the corresponding scene card; final-video requests highlight the exact media-job review card. It scrolls to the card and focuses an existing control. It **never clicks an approval button**.

Script quality reviews currently have no item-specific review card in the Pipeline Monitor and therefore show an explicit fallback message rather than pretending an item was selected. The same fallback applies when a scene/video is missing, not rendered, or outside the inspected project. Image requests highlight the parent scene card, not a separate image preview. The user must confirm the content and use the existing token-protected human-review action.

No database changes. No automatic approval, rejection, retry, rendering or publishing. Browser and Windows/MySQL runtime tests remain pending.

```powershell
cd E:\xampp\htdocs\NAYAK_AI_Social
git pull origin main
python scripts/tests/check_item_approval_navigation.py
```

Open `http://127.0.0.1/NAYAK_AI_Social/frontend/pages/approval-center/` and use **Open project review** for a pending item.
