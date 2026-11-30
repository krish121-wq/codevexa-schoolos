<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

class CaptchaService
{
    public function generate(string $channel = 'default'): array
    {
        $a = random_int(2, 19);
        $b = random_int(1, 9);
        $question = "{$a} + {$b} = ?";
        $answer = (string) ($a + $b);

        session()->put("schoolos_captcha_{$channel}", Hash::make($answer));

        return [
            'question' => $question,
            'image' => $this->renderPngDataUri($question),
        ];
    }

    public function verify(string $channel, ?string $input): bool
    {
        $hash = session()->pull("schoolos_captcha_{$channel}");
        if (! is_string($hash) || $input === null || trim($input) === '') {
            return false;
        }

        return Hash::check(trim($input), $hash);
    }

    private function renderPngDataUri(string $text): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $img = imagecreatetruecolor(150, 42);
        if ($img === false) {
            return null;
        }

        $bg = imagecolorallocate($img, 241, 245, 249);
        $fg = imagecolorallocate($img, 10, 18, 55);
        $noise = imagecolorallocate($img, 11, 124, 143);

        imagefilledrectangle($img, 0, 0, 150, 42, (int) $bg);

        for ($i = 0; $i < 4; $i++) {
            imageline($img, random_int(0, 150), random_int(0, 42), random_int(0, 150), random_int(0, 42), (int) $noise);
        }

        imagestring($img, 5, 22, 13, $text, (int) $fg);

        ob_start();
        imagepng($img);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,'.base64_encode($binary);
    }
}
