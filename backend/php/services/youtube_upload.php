<?php
declare(strict_types=1);
require_once __DIR__ . '/youtube_oauth.php';
function youtube_video_file(string $filename): string {
    if (!preg_match('/^render_[a-f0-9]{20}\.mp4$/D', $filename)) throw new InvalidArgumentException('Only rendered MP4 files are allowed');
    $base = realpath(dirname(__DIR__,3).'/storage/videos');
    if ($base === false) throw new InvalidArgumentException('Video storage missing');
    $path = realpath($base.DIRECTORY_SEPARATOR.$filename);
    if ($path === false || dirname($path) !== $base || !is_file($path) || is_link($path)) throw new InvalidArgumentException('Video not found');
    $size = filesize($path);
    if ($size === false || $size < 1 || $size > 100 * 1024 * 1024) throw new InvalidArgumentException('Video must be between 1 byte and 100 MB');
    return $path;
}
function youtube_upload_private(int $channelId,string $filename,string $title,string $description): string {
    $stmt=db()->prepare('SELECT token_ciphertext FROM youtube_connections WHERE channel_id=?');
    $stmt->execute([$channelId]);
    $encrypted=$stmt->fetchColumn();
    if (!is_string($encrypted)) throw new RuntimeException('Connect YouTube first');
    $tokens=youtube_decrypt($encrypted);
    $scope=(string)($tokens['scope'] ?? '');
    if (!in_array('https://www.googleapis.com/auth/youtube.upload',explode(' ',$scope),true)) {
        throw new RuntimeException('Reconnect YouTube and grant upload scope');
    }
    youtube_refresh($channelId);
    $stmt->execute([$channelId]);
    $tokens=youtube_decrypt((string)$stmt->fetchColumn());
    $path=youtube_video_file($filename);
    $size=filesize($path);
    $metadata=json_encode(['snippet'=>['title'=>$title,'description'=>$description,'categoryId'=>'22'],
        'status'=>['privacyStatus'=>'private','selfDeclaredMadeForKids'=>false]],JSON_THROW_ON_ERROR);
    $ch=curl_init('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$metadata,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>30,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$tokens['access_token'],'Content-Type: application/json; charset=UTF-8',
            'X-Upload-Content-Type: video/mp4','X-Upload-Content-Length: '.$size]]);
    $response=curl_exec($ch);
    $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $headerSize=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);
    curl_close($ch);
    if (!is_string($response) || $code !== 200) throw new RuntimeException('YouTube upload session initialization failed');
    $headers=substr($response,0,$headerSize);
    if (!preg_match('/^Location:\s*(https:\/\/[^\r\n]+)\r?$/mi',$headers,$match)) throw new RuntimeException('Missing upload location');
    $url=trim($match[1]);
    $parts=parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'www.googleapis.com' ||
        !str_starts_with($parts['path'] ?? '', '/upload/youtube/v3/videos')) throw new RuntimeException('Invalid Google upload location');
    $fp=fopen($path,'rb');
    if ($fp === false) throw new RuntimeException('Could not read video');
    try {
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$fp,CURLOPT_INFILESIZE=>$size,
            CURLOPT_CUSTOMREQUEST=>'PUT',CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>900,
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: video/mp4','Content-Length: '.$size]]);
        $body=curl_exec($ch);
        $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_close($ch);
    } finally { fclose($fp); }
    if (!is_string($body) || !in_array($status,[200,201],true)) throw new RuntimeException('YouTube video upload failed; check YouTube Studio before retrying');
    $data=json_decode($body,true);
    if (!is_array($data) || !is_string($data['id'] ?? null)) throw new RuntimeException('Google did not return a video ID');
    return $data['id'];
}
