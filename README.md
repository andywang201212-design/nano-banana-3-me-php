# Nano Banana 3 PHP Helper (nanobanana-3.me)

A lightweight, offline PHP helper for planning work in [Nano Banana 3](https://nanobanana-3.me/), a browser-based AI image generator and photo editor. Start with a written description to create an image, or upload a photo and describe the change you want; choose the aspect ratio and output resolution before generating.

The library makes no network calls.

## Features

- `PromptHelper::buildPrompt()` builds structured prompts (subject, style, composition, lighting, camera, exact on-image text) and checks the 20,000 character prompt limit.
- `PromptHelper::editInstruction()` writes edit instructions that name what must stay unchanged.
- `PromptHelper::dimensions()` converts aspect ratios (1:1, 4:3, 3:4, 16:9, 9:16, 3:2, 2:3) and resolution tiers (1K, 2K, 4K, 8K) into nominal pixel sizes.
- `PromptHelper::validateUpload()` checks that a reference photo is JPEG, PNG or WebP and at most 30 MB.

## Installation

```bash
composer require andywang201212-design/nano-banana-3-me
```

## Usage

```php
<?php

use NanoBanana3Me\PromptHelper;

echo PromptHelper::buildPrompt(
    'a product photo of a ceramic pour-over mug',
    null,
    'centered on a pale oak surface',
    'soft light from the left'
);
// a product photo of a ceramic pour-over mug. Composition: centered on a pale oak surface. Lighting: soft light from the left.

echo PromptHelper::editInstruction('replace the background with pale blue paper', ['the lettering on the package']);
// Replace the background with pale blue paper. Keep unchanged: the lettering on the package.

print_r(PromptHelper::dimensions('16:9', '2K'));
// [2048, 1152]
```

## Links

- [Nano Banana 3](https://nanobanana-3.me/)
