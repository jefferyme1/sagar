<?php
namespace App\Services;

use App\Core\Database;
use App\Helpers\SecretVault;

final class SmtpMailer
{
    public static function send(string $to,string $subject,string $body,?string $attachmentPath=null): void
    {
        if(!filter_var($to,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Recipient email is invalid.');
        $db=Database::connection();$settings=$db->query('SELECT * FROM email_smtp_settings ORDER BY id LIMIT 1')->fetch();
        if(!$settings||$settings['status']!=='configured'||empty($settings['smtp_host'])||empty($settings['from_email']))throw new \RuntimeException('SMTP is not configured and active.');
        $password='';if(!empty($settings['smtp_username'])){$s=$db->prepare("SELECT encrypted_secret,secret_nonce FROM secure_credentials WHERE service_type='smtp' AND public_identifier=? AND status IN ('configured','placeholder','rotation_due') ORDER BY id DESC LIMIT 1");$s->execute([$settings['smtp_username']]);$credential=$s->fetch();if($credential)$password=SecretVault::decrypt($credential['encrypted_secret']??null,$credential['secret_nonce']??null)??'';}
        $host=$settings['smtp_host'];$port=(int)($settings['smtp_port']?:587);$encryption=strtolower((string)$settings['encryption']);$target=($encryption==='ssl'?'ssl://':'').$host.':'.$port;
        $socket=@stream_socket_client($target,$errno,$errstr,20,STREAM_CLIENT_CONNECT);
        if(!$socket)throw new \RuntimeException("SMTP connection failed: {$errstr} ({$errno}).");
        stream_set_timeout($socket,20);self::expect($socket,[220]);self::command($socket,'EHLO localhost',[250]);
        if(in_array($encryption,['tls','starttls'],true)){self::command($socket,'STARTTLS',[220]);if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new \RuntimeException('SMTP TLS negotiation failed.');self::command($socket,'EHLO localhost',[250]);}
        if(!empty($settings['smtp_username'])){self::command($socket,'AUTH LOGIN',[334]);self::command($socket,base64_encode($settings['smtp_username']),[334]);self::command($socket,base64_encode($password),[235]);}
        self::command($socket,'MAIL FROM:<'.$settings['from_email'].'>',[250]);self::command($socket,'RCPT TO:<'.$to.'>',[250,251]);self::command($socket,'DATA',[354]);
        $boundary='=_GDP_'.bin2hex(random_bytes(12));$headers=[
            'Date: '.date(DATE_RFC2822),
            'From: '.self::headerText($settings['from_name']?:'AARJAY GDP Portal').' <'.$settings['from_email'].'>',
            'To: <'.$to.'>',
            'Subject: '.self::headerText($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="'.$boundary.'"',
        ];
        $message=implode("\r\n",$headers)."\r\n\r\n--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body));
        if($attachmentPath&&is_file($attachmentPath)){$name=basename($attachmentPath);$message.="\r\n--{$boundary}\r\nContent-Type: application/pdf; name=\"{$name}\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"{$name}\"\r\n\r\n".chunk_split(base64_encode((string)file_get_contents($attachmentPath)));}
        $message.="\r\n--{$boundary}--\r\n";$message=preg_replace('/^\./m','..',$message);
        fwrite($socket,$message."\r\n.\r\n");self::expect($socket,[250]);self::command($socket,'QUIT',[221]);fclose($socket);
    }

    private static function command($socket,string $command,array $codes): void {fwrite($socket,$command."\r\n");self::expect($socket,$codes);}
    private static function expect($socket,array $codes): void {$response='';do{$line=fgets($socket,515);if($line===false)throw new \RuntimeException('SMTP server closed the connection.');$response.=$line;}while(isset($line[3])&&$line[3]==='-');$code=(int)substr($response,0,3);if(!in_array($code,$codes,true))throw new \RuntimeException('SMTP error: '.trim($response));}
    private static function headerText(string $value): string {return '=?UTF-8?B?'.base64_encode(str_replace(["\r","\n"],' ',$value)).'?=';}
}
