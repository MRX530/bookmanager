<?php
declare(strict_types=1);

/** Administración de sesión; no almacena contraseñas en texto plano. */
final class Auth {
    private const IDLE_SECONDS = 1800;
    private const MAX_ATTEMPTS = 5;
    private const BLOCK_SECONDS = 120;
    private string $hash;

    public function __construct(?string $hash = null) {
        $file = __DIR__.'/../config/auth.local.php';
        $this->hash = $hash ?? (is_file($file) ? (string)require $file : (string)getenv('BOOKMANAGER_ADMIN_HASH'));
    }
    public function rateKey(string $address): string {return hash_hmac('sha256',$address,$this->hash);}
    public function configured(): bool {
        return $this->hash !== '' && password_get_info($this->hash)['algo'] !== null;
    }
    private function credentialVersion(): string {return hash('sha256',$this->hash);}
    public function active(): bool {
        $last = $_SESSION['admin_last'] ?? null;
        if (!$this->configured() || !is_int($last) || time()-$last >= self::IDLE_SECONDS || !is_string($_SESSION['admin_credential']??null) || !hash_equals($this->credentialVersion(),$_SESSION['admin_credential'])) {
            if(isset($_SESSION['admin_last'])||isset($_SESSION['admin_credential']))unset($_SESSION['csrf']);
            unset($_SESSION['admin_last'],$_SESSION['admin_credential'],$_SESSION['bm_import']);
            return false;
        }
        $_SESSION['admin_last'] = time();
        return true;
    }
    public function blocked(): bool {
        return (int)($_SESSION['admin_block_until'] ?? 0) > time();
    }
    public function login(string $password): bool {
        if (!$this->configured() || $this->blocked()) return false;
        if (strlen($password) <= 1024 && password_verify($password,$this->hash)) {
            session_regenerate_id(true);
            unset($_SESSION['admin_attempts'],$_SESSION['admin_block_until'],$_SESSION['csrf'],$_SESSION['bm_import']);
            $_SESSION['admin_last']=time();
            $_SESSION['admin_credential']=$this->credentialVersion();
            return true;
        }
        $attempts=(int)($_SESSION['admin_attempts']??0)+1;
        $_SESSION['admin_attempts']=$attempts;
        if ($attempts>=self::MAX_ATTEMPTS) {
            $_SESSION['admin_block_until']=time()+self::BLOCK_SECONDS;
            $_SESSION['admin_attempts']=0;
        }
        return false;
    }
    public function logout(): void {
        unset($_SESSION['admin_last'],$_SESSION['admin_credential'],$_SESSION['csrf'],$_SESSION['bm_import']);
        session_regenerate_id(true);
    }
}
