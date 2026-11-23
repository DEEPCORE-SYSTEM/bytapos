<?php
return ['module_version' => '1.0.0', 'gemini_key' => env('GEMINI_API_KEY'), 'gemini_model' => env('PRODUCT_OCR_GEMINI_MODEL', 'gemini-2.5-flash'), 'image_model' => env('PRODUCT_OCR_IMAGE_MODEL', 'gemini-2.5-flash-image')];
