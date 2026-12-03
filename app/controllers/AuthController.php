<?php
class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::user()) redirect('my/index');
        $error = '';
        if (is_post()) {
            $res = Auth::attempt(trim((string) post('username')), (string) post('password'));
            if ($res === 'ok') {
                $to = $_SESSION['after_login'] ?? null; unset($_SESSION['after_login']);
                redirect('my/index');
            }
            $error = ['locked' => _t('تم قفل الحساب مؤقتًا بسبب محاولات متكررة. حاول بعد 15 دقيقة.', 'Account temporarily locked. Try again in 15 minutes.'), 'throttled' => _t('محاولات كثيرة من هذا الجهاز. حاول لاحقًا.', 'Too many attempts. Try later.')][$res] ?? _t('اسم المستخدم أو كلمة المرور غير صحيحة', 'Invalid username or password');
        }
        View::render('auth/login', ['error' => $error, 'title' => _t('تسجيل الدخول', 'Sign in')], '');
    }

    public function logout(): void
    {
        if (Auth::user()) Audit::log('logout', 'user', uid());
        Auth::logout();
        redirect('auth/login');
    }
}
