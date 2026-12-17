<?php
use ITOMS\Database as DB;
group('Knowledge base');
$ed = as_user('demo-editor'); $emp = as_user('demo-employee'); $mgr = as_user('demo-manager'); $tech = as_user('demo-technician'); $aud = as_user('demo-auditor');
$title = 'TEST article ' . bin2hex(random_bytes(3)); $cat = (int)DB::val('SELECT id FROM kb_categories LIMIT 1');
$ed->get('/knowledge/new'); check('Editor can open the article form', $ed->code === 200 && $ed->has('Problem description'));
$ed->post('/knowledge', ['title' => $title, 'category_id' => $cat, 'visibility' => 'everyone', 'problem' => 'Printer offline', 'symptoms' => 'Offline status', 'solution' => "1. Power cycle\n2. **Re-add** the printer\n<script>alert('x')</script>\n[bad](javascript:alert(1)) [good](https://example.com)\n![pic](https://example.com/a.png)", 'tags' => 'Printer, Windows']);
check('Saving creates a draft', $ed->code === 302 && preg_match('#/knowledge/(\d+)#', (string)$ed->location, $m) === 1); $id = (int)($m[1] ?? 0);
$a = DB::one('SELECT * FROM kb_articles WHERE id=?', [$id]); check('New articles are drafts at version 1', $a['status'] === 'draft' && (int)$a['version'] === 1);
check('A version snapshot is stored', (int)DB::val('SELECT COUNT(*) FROM kb_versions WHERE article_id=?', [$id]) === 1);
check('Tags are normalised and attached', (int)DB::val('SELECT COUNT(*) FROM kb_article_tags WHERE article_id=?', [$id]) === 2);
$emp->get("/knowledge/$id"); check('Drafts are invisible to employees (404)', $emp->code === 404);
$emp->get('/knowledge?q=' . urlencode($title)); check('Drafts do not appear in employee search', !$emp->has('>' . $title . '</a>'));
$ed->get("/knowledge/$id"); check('Markdown renders bold and list', $ed->has('<strong>Re-add</strong>') && $ed->has('<ol>'));
check('Raw HTML/script is escaped (no stored XSS)', !$ed->has("<script>alert('x')") && $ed->has('&lt;script&gt;'));
check('javascript: links are not turned into links', !$ed->has('href="javascript:'));
check('https links open safely (noopener)', $ed->has('rel="noopener noreferrer nofollow"'));
$ed->post("/knowledge/$id/status", ['to' => 'published']); check('Editor with publish rights... (editor role has knowledge.publish) can publish', DB::val('SELECT status FROM kb_articles WHERE id=?', [$id]) === 'published');
$emp->get("/knowledge/$id"); check('Published article is visible to employees', $emp->code === 200 && $emp->has($title));
$emp->get('/knowledge?q=' . urlencode('Printer offline')); check('Search finds the published article', $emp->has('>' . $title . '</a>'));
$emp->get('/knowledge?tag=printer'); check('Tag filter works', $emp->has('>' . $title . '</a>'));
$emp->get('/knowledge?category=' . $cat); check('Category filter works', $emp->code === 200);
$emp->get("/knowledge/$id/edit"); check('Employee cannot edit articles (403)', $emp->code === 403);
$emp->post("/knowledge/$id/status", ['to' => 'archived']); check('Employee cannot archive (403)', $emp->code === 403 && DB::val('SELECT status FROM kb_articles WHERE id=?', [$id]) === 'published');
$tech->post("/knowledge/$id/status", ['to' => 'archived']); check('Technician without publish rights cannot archive (setStatus refuses)', DB::val('SELECT status FROM kb_articles WHERE id=?', [$id]) === 'published');
// edit -> new version
$ed->get("/knowledge/$id/edit"); $ed->post("/knowledge/$id/edit", ['version' => 1, 'title' => $title, 'category_id' => $cat, 'visibility' => 'everyone', 'solution' => 'Updated steps', 'tags' => 'printer', 'problem' => 'Printer offline']);
check('Editing bumps the version and stores history', (int)DB::val('SELECT version FROM kb_articles WHERE id=?', [$id]) === 2 && (int)DB::val('SELECT COUNT(*) FROM kb_versions WHERE article_id=?', [$id]) === 2);
$ed->post("/knowledge/$id/edit", ['version' => 1, 'title' => 'stale', 'solution' => 'x']); check('Stale article edit is rejected', DB::val('SELECT title FROM kb_articles WHERE id=?', [$id]) === $title);
// workflow for a non-publisher author (technician can write)
$tech->get('/knowledge/new'); check('Technician can write articles', $tech->code === 200);
$tt = 'TEST tech article ' . bin2hex(random_bytes(3)); $tech->post('/knowledge', ['title' => $tt, 'visibility' => 'everyone', 'solution' => 'Do things', 'problem' => 'p']); preg_match('#/knowledge/(\d+)#', (string)$tech->location, $m2); $tid = (int)$m2[1];
$tech->get("/knowledge/$tid"); $tech->post("/knowledge/$tid/status", ['to' => 'published']); check('Author without publish permission cannot self-publish', DB::val('SELECT status FROM kb_articles WHERE id=?', [$tid]) === 'draft');
$tech->post("/knowledge/$tid/status", ['to' => 'in_review']); check('Author can submit for review', DB::val('SELECT status FROM kb_articles WHERE id=?', [$tid]) === 'in_review');
check('Reviewers are notified', (int)DB::val('SELECT COUNT(*) FROM notifications WHERE title="Article awaiting review" AND body=?', [$tt]) >= 1);
$mgr->get("/knowledge/$tid"); $mgr->post("/knowledge/$tid/status", ['to' => 'published']); check('Manager approves and publishes', DB::val('SELECT status FROM kb_articles WHERE id=?', [$tid]) === 'published' && (int)DB::val('SELECT approved_by FROM kb_articles WHERE id=?', [$tid]) > 0);
// IT-only visibility
$internal = DB::val('SELECT id FROM kb_articles WHERE visibility="it_staff" AND status="published" LIMIT 1'); $emp->get("/knowledge/$internal"); check('IT-staff-only article is hidden from employees (404)', $emp->code === 404);
$tech->get("/knowledge/$internal"); check('IT-staff-only article is readable by technicians', $tech->code === 200);
$emp->get('/knowledge'); check('IT-only articles are absent from the employee list', !$emp->has('Server room cooling alarm'));
// feedback
$emp->get("/knowledge/$id"); $emp->post("/knowledge/$id/feedback", ['helpful' => '1']); $emp->post("/knowledge/$id/feedback", ['helpful' => '0']);
check('Feedback is stored once per user and can be changed', (int)DB::val('SELECT COUNT(*) FROM kb_feedback WHERE article_id=? AND user_id=(SELECT id FROM users WHERE email="demo-employee@itoms.local")', [$id]) === 1 && (int)DB::val('SELECT unhelpful_count FROM kb_articles WHERE id=?', [$id]) === 1 && (int)DB::val('SELECT helpful_count FROM kb_articles WHERE id=?', [$id]) === 0);
$aud->get('/knowledge/new'); check('Auditor cannot write articles (403)', $aud->code === 403);
$ed->get("/knowledge/$id"); check('Version history visible to writers', $ed->has('Version history'));
$ed->post("/knowledge/$id/status", ['to' => 'archived']); check('Publisher can archive', DB::val('SELECT status FROM kb_articles WHERE id=?', [$id]) === 'archived'); $emp->get("/knowledge/$id"); check('Archived articles disappear for employees', $emp->code === 404);
