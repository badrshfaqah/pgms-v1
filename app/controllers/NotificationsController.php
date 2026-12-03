<?php
class NotificationsController extends Controller
{
    public function index(): void
    {
        $rows = DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 200', [uid()]);
        $this->render('notifications/index', ['rows' => $rows, 'title' => _t('الإشعارات', 'Notifications')]);
    }

    public function open(): void
    {
        $n = DB::row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [reqi('id'), uid()]);
        if (!$n) redirect('notifications/index');
        DB::update('notifications', ['is_read' => 1], 'id = ?', [$n['id']]);
        $link = (string) $n['link'];
        if (!str_starts_with($link, 'index.php')) $link = 'index.php';
        header('Location: ' . $link);
        exit;
    }

    public function readAll(): void
    {
        DB::update('notifications', ['is_read' => 1], 'user_id = ?', [uid()]);
        redirect('notifications/index');
    }
}
