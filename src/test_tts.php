<?php
$url = 'https://translate.google.com/translate_tts?ie=UTF-8&q=' . urlencode('Hello, I am testing the mock voice.') . '&tl=en&client=tw-ob';
$res = file_get_contents($url);
echo strlen($res);
