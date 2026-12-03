<?php
class DocumentsController extends Controller
{
    private function load(): array
    {
        $d = DB::row('SELECT * FROM documents WHERE id = ?', [reqi('id')]);
        if (!$d) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        if ($d['project_id']) $this->project((int) $d['project_id'], 'documents.view'); else require_perm('documents.view');
        if (in_array($d['confidentiality'], ['confidential', 'restricted'], true) && !can('documents.manage', $d['project_id'] ? (int) $d['project_id'] : null) && (int) $d['created_by'] !== uid()) {
            if ($d['confidentiality'] === 'restricted' || !can('projects.edit', (int) $d['project_id'])) require_perm('__none__');
        }
        return $d;
    }

    public function index(): void
    {
        $p = $this->project(reqi('project_id'), 'documents.view');
        $w = 'd.project_id = ?'; $a = [$p['id']];
        if ($c = reqi('category_id')) { $w .= ' AND d.category_id = ?'; $a[] = $c; }
        $rows = DB::all("SELECT d.* FROM documents d WHERE $w ORDER BY d.updated_at DESC", $a);
        $this->render('documents/index', ['p' => $p, 'rows' => $rows, 'tab' => 'documents', 'title' => _t('مكتبة المستندات', 'Document library')]);
    }

    public function form(): void
    {
        $d = reqi('id') ? $this->load() : null;
        $p = $this->project($d ? (int) $d['project_id'] : reqi('project_id'), 'documents.manage');
        $d = $d ?: ['id' => 0, 'entity_type' => req('entity_type'), 'entity_id' => reqi('entity_id') ?: null, 'confidentiality' => 'internal'];
        $this->render('documents/form', ['p' => $p, 'd' => $d, 'tab' => 'documents', 'title' => _t('رفع مستند', 'Upload document')]);
    }

    public function upload(): void
    {
        $id = reqi('id');
        $old = $id ? $this->load() : null;
        $p = $this->project($old ? (int) $old['project_id'] : reqi('project_id'), 'documents.manage');
        try { [$stored, $orig, $mime, $size] = Upload::store($_FILES['file'] ?? [], 'docs'); }
        catch (RuntimeException $e) { flash('error', $e->getMessage()); back(); }
        if ($old) {
            $v = (int) $old['current_version'] + 1;
            DB::update('documents', ['current_version' => $v, 'updated_at' => DB::now()], 'id = ?', [$id]);
        } else {
            $et = in_array(post('entity_type'), ['deliverable', 'task', 'milestone', 'meeting', 'change'], true) ? post('entity_type') : null;
            $title = trim((string) post('title')) ?: $orig;
            $id = DB::insert('documents', ['project_id' => $p['id'], 'entity_type' => $et, 'entity_id' => $et ? (int) post('entity_id') : null, 'category_id' => (int) post('category_id') ?: null, 'title' => mb_substr($title, 0, 250),
                'confidentiality' => in_array(post('confidentiality'), Lang::enumKeys('confidentiality'), true) ? post('confidentiality') : 'internal', 'current_version' => 1, 'created_by' => uid(), 'created_at' => DB::now(), 'updated_at' => DB::now()]);
            $v = 1;
        }
        DB::insert('document_versions', ['document_id' => $id, 'version' => $v, 'file_name' => $stored, 'original_name' => $orig, 'mime' => $mime, 'size' => $size, 'notes' => mb_substr((string) post('notes'), 0, 250), 'uploaded_by' => uid(), 'created_at' => DB::now()]);
        Audit::log('document.upload', 'document', $id, ['version' => $v, 'file' => $orig]);
        Progress::touch((int) $p['id']);
        flash('success', _t('تم رفع المستند', 'Document uploaded'));
        $doc = DB::row('SELECT * FROM documents WHERE id = ?', [$id]);
        if ($doc['entity_type'] === 'deliverable') redirect('deliverables/view', ['id' => $doc['entity_id']]);
        if ($doc['entity_type'] === 'task') redirect('tasks/view', ['id' => $doc['entity_id']]);
        redirect('documents/view', ['id' => $id]);
    }

    public function view(): void
    {
        $d = $this->load();
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$d['project_id']]);
        $versions = DB::all('SELECT * FROM document_versions WHERE document_id = ? ORDER BY version DESC', [$d['id']]);
        $this->render('documents/view', ['d' => $d, 'p' => $p, 'versions' => $versions, 'tab' => 'documents', 'title' => $d['title']]);
    }

    public function download(): void
    {
        $d = $this->load();
        $v = reqi('v') ? DB::row('SELECT * FROM document_versions WHERE document_id = ? AND version = ?', [$d['id'], reqi('v')]) : DB::row('SELECT * FROM document_versions WHERE document_id = ? ORDER BY version DESC LIMIT 1', [$d['id']]);
        if (!$v) { flash('error', _t('الملف غير موجود', 'File not found')); back(); }
        Audit::log('document.download', 'document', $d['id'], ['version' => $v['version']]);
        try { Upload::send($v['file_name'], $v['original_name'] ?: 'file', $v['mime'] ?: 'application/octet-stream'); }
        catch (RuntimeException $e) { flash('error', _t('الملف غير موجود على الخادم', 'File missing on server')); back(); }
    }

    public function delete(): void
    {
        $d = $this->load();
        $this->project((int) $d['project_id'], 'documents.manage');
        foreach (DB::all('SELECT file_name FROM document_versions WHERE document_id = ?', [$d['id']]) as $v) { try { @unlink(Upload::path($v['file_name'])); } catch (RuntimeException $e) { } }
        DB::delete('document_versions', 'document_id = ?', [$d['id']]);
        DB::delete('documents', 'id = ?', [$d['id']]);
        Audit::log('document.delete', 'document', $d['id'], ['title' => $d['title']]);
        redirect('documents/index', ['project_id' => $d['project_id']]);
    }
}
