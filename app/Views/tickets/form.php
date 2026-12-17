<?php $title = 'New ticket'; ?>
<div class="pagehead"><div><h1>Report an issue</h1><p class="muted">Tell IT what's wrong. Check the <a href="<?= e(url('/knowledge')) ?>">knowledge base</a> first — your answer may already be there.</p></div></div>
<div class="card formcard"><?= form_open('/tickets', 'enctype="multipart/form-data" id="ticketForm"') ?><input type="hidden" name="client_uuid" value="<?= e(uuid4()) ?>">
<div class="formgrid">
<?= f_input('Subject', 'subject', old('subject'), ['required' => 1, 'class' => 'span2', 'attrs' => 'maxlength="190"']) ?>
<?= f_select('Category', 'category_id', opts($categories), old('category_id'), ['required' => 1]) ?>
<?= f_select('Priority', 'priority', TICKET_PRIORITIES, old('priority', 'medium'), ['required' => 1, 'no_blank' => 1]) ?>
<?= f_text('What is happening?', 'description', old('description'), ['required' => 1, 'rows' => 6, 'class' => 'span2', 'hint' => 'Include error messages and what you already tried.']) ?>
<?php if ($assets) { ?><?= f_select('Related asset (optional)', 'asset_id', opts($assets), old('asset_id')) ?><?php } ?>
<?php if ($services) { ?><?= f_select('Related service (optional)', 'service_id', opts($services), old('service_id')) ?><?php } ?>
<?php if ($articles) { ?><?= f_select('Related article (optional)', 'kb_article_id', opts($articles), old('kb_article_id')) ?><?php } ?>
<label class="fld span2"><span>Screenshot or file (optional)</span><input type="file" name="file" accept=".png,.jpg,.jpeg,.gif,.pdf,.txt,.log"><small>PNG, JPG, GIF, PDF or text, up to 4 MB.</small></label>
</div><p><button class="btn primary">Submit ticket</button> <a class="btn ghost" href="<?= e(url('/tickets')) ?>">Cancel</a></p>
<p class="muted small" id="offlineHint" hidden>You're offline. Submitting will save this ticket on this device as a draft and send it when you reconnect.</p></form></div>
