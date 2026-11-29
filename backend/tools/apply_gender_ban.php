<?php
/**
 * تعديل ملفات السيرفر لإضافة:
 *  - الجنس للمستفيد ومقدم الخدمة (لصورة المستخدم الافتراضية)
 *  - منع دخول مقدم الخدمة المحظور بسبب التقييم المنخفض، وإخفاء خدماته
 *
 * التشغيل على السيرفر:
 *   php apply_gender_ban.php ~/www/php_backend/src
 *
 * يسوي نسخة احتياطية لكل ملف (.bak-gender) قبل التعديل،
 * ويرجّع النسخة الأصلية تلقائياً إذا صار خطأ.
 */
declare(strict_types=1);

$dir = rtrim($argv[1] ?? '', '/');
if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "اكتبي مسار مجلد src\n"); exit(1); }

$pairs = json_decode(base64_decode('eyJBdXRoIjogW1sicC5pZCBBUyBwcm92aWRlcl9pZCwgcC5hZ2UgQVMgcF9hZ2UsIiwgInAuaWQgQVMgcHJvdmlkZXJfaWQsIHAuZ2VuZGVyIEFTIHBfZ2VuZGVyLCBwLmFnZSBBUyBwX2FnZSwiXSwgWyIgICAgICAgICAgICAnZ2VuZGVyJyA9PiAkcm93WydiX2dlbmRlciddLFxuIiwgIiAgICAgICAgICAgICdnZW5kZXInID0+ICRpc1Byb3ZpZGVyID8gKCRyb3dbJ3BfZ2VuZGVyJ10gPz8gJ3Vuc3BlY2lmaWVkJykgOiAoJHJvd1snYl9nZW5kZXInXSA/PyAndW5zcGVjaWZpZWQnKSxcbiJdLCBbIiAgICAgICAgICAgICAgICAndmVyaWZpY2F0aW9uU3RhdHVzJyA9PiAkcm93Wyd2ZXJpZmljYXRpb25fc3RhdHVzJ10sXG4iLCAiICAgICAgICAgICAgICAgICd2ZXJpZmljYXRpb25TdGF0dXMnID0+ICRyb3dbJ3ZlcmlmaWNhdGlvbl9zdGF0dXMnXSxcbiAgICAgICAgICAgICAgICAnZ2VuZGVyJyA9PiAkcm93WydwX2dlbmRlciddID8/ICd1bnNwZWNpZmllZCcsXG4iXSwgWyIgICAgcHVibGljIHN0YXRpYyBmdW5jdGlvbiByZWdpc3RlcihzdHJpbmcgJHJvbGUpOiBuZXZlclxuIiwgIiAgICAvKiog2KfZhNis2YbYsyAo2KfYrtiq2YrYp9ix2YopOiBtYWxlINij2YggZmVtYWxlICovXG4gICAgcHJpdmF0ZSBzdGF0aWMgZnVuY3Rpb24gZ2VuZGVyKGFycmF5ICRkYXRhKTogP3N0cmluZ1xuICAgIHtcbiAgICAgICAgaWYgKCFpc3NldCgkZGF0YVsnZ2VuZGVyJ10pIHx8ICRkYXRhWydnZW5kZXInXSA9PT0gJycpIHJldHVybiBudWxsO1xuICAgICAgICBpZiAoIWluX2FycmF5KCRkYXRhWydnZW5kZXInXSwgWydtYWxlJywgJ2ZlbWFsZScsICd1bnNwZWNpZmllZCddLCB0cnVlKSkgc2VsZjo6aW52YWxpZCgn2YLZitmF2Kkg2KfZhNis2YbYsyDYutmK2LEg2LXYp9mE2K3YqScpO1xuICAgICAgICByZXR1cm4gJGRhdGFbJ2dlbmRlciddO1xuICAgIH1cblxuICAgIHB1YmxpYyBzdGF0aWMgZnVuY3Rpb24gcmVnaXN0ZXIoc3RyaW5nICRyb2xlKTogbmV2ZXJcbiJdLCBbIiAgICAgICAgJHByZWZMYW5nID0gVXRpbDo6b3B0VGV4dCgkZGF0YSwgJ3ByZWZlcnJlZExhbmd1YWdlJywgMTAwKTtcbiAgICAgICAgaWYgKCRyb2xlID09PSAncHJvdmlkZXInKSB7IiwgIiAgICAgICAgJHByZWZMYW5nID0gVXRpbDo6b3B0VGV4dCgkZGF0YSwgJ3ByZWZlcnJlZExhbmd1YWdlJywgMTAwKTtcbiAgICAgICAgJGdlbmRlciA9IHNlbGY6OmdlbmRlcigkZGF0YSk7XG4gICAgICAgIGlmICgkcm9sZSA9PT0gJ3Byb3ZpZGVyJykgeyJdLCBbIklOU0VSVCBJTlRPIHByb3ZpZGVycyAodXNlcl9pZCwgYWdlLCBuYXRpb25hbGl0eSwgc2VydmljZV90eXBlLCBleHBlcmllbmNlX3llYXJzLCBsYW5ndWFnZXMsIGJpbykgVkFMVUVTICg/LCA/LCA/LCA/LCA/LCA/LCA/KScpO1xuICAgICAgICAgICAgICAgICRzdG10LT5leGVjdXRlKFskaWQsICRhZ2UsICRuYXRpb25hbGl0eSwgJHNlcnZpY2VUeXBlLCIsICJJTlNFUlQgSU5UTyBwcm92aWRlcnMgKHVzZXJfaWQsIGFnZSwgbmF0aW9uYWxpdHksIGdlbmRlciwgc2VydmljZV90eXBlLCBleHBlcmllbmNlX3llYXJzLCBsYW5ndWFnZXMsIGJpbykgVkFMVUVTICg/LCA/LCA/LCA/LCA/LCA/LCA/LCA/KScpO1xuICAgICAgICAgICAgICAgICRzdG10LT5leGVjdXRlKFskaWQsICRhZ2UsICRuYXRpb25hbGl0eSwgJGdlbmRlciA/PyAndW5zcGVjaWZpZWQnLCAkc2VydmljZVR5cGUsIl0sIFsiSU5TRVJUIElOVE8gYmVuZWZpY2lhcnlfcHJvZmlsZXMgKHVzZXJfaWQsIGFnZSwgbmF0aW9uYWxpdHkpIFZBTFVFUyAoPywgPywgPyknKTtcbiAgICAgICAgICAgICAgICAkc3RtdC0+ZXhlY3V0ZShbJGlkLCAkYWdlLCAkbmF0aW9uYWxpdHldKTsiLCAiSU5TRVJUIElOVE8gYmVuZWZpY2lhcnlfcHJvZmlsZXMgKHVzZXJfaWQsIGFnZSwgbmF0aW9uYWxpdHksIGdlbmRlcikgVkFMVUVTICg/LCA/LCA/LCA/KScpO1xuICAgICAgICAgICAgICAgICRzdG10LT5leGVjdXRlKFskaWQsICRhZ2UsICRuYXRpb25hbGl0eSwgJGdlbmRlciA/PyAndW5zcGVjaWZpZWQnXSk7Il0sIFsiICAgICAgICAkcHJlZkxhbmcgPSBVdGlsOjpvcHRUZXh0KCRkYXRhLCAncHJlZmVycmVkTGFuZ3VhZ2UnLCAxMDApO1xuICAgICAgICAkZGIgPSBEYXRhYmFzZTo6Y29ubmVjdCgpOyIsICIgICAgICAgICRwcmVmTGFuZyA9IFV0aWw6Om9wdFRleHQoJGRhdGEsICdwcmVmZXJyZWRMYW5ndWFnZScsIDEwMCk7XG4gICAgICAgICRnZW5kZXIgPSBzZWxmOjpnZW5kZXIoJGRhdGEpO1xuICAgICAgICAkZGIgPSBEYXRhYmFzZTo6Y29ubmVjdCgpOyJdLCBbIlVQREFURSBwcm92aWRlcnMgU0VUIGFnZSA9ID8sIG5hdGlvbmFsaXR5ID0gQ09BTEVTQ0UoPywgbmF0aW9uYWxpdHkpLCBzZXJ2aWNlX3R5cGUgPSA/IiwgIlVQREFURSBwcm92aWRlcnMgU0VUIGFnZSA9ID8sIG5hdGlvbmFsaXR5ID0gQ09BTEVTQ0UoPywgbmF0aW9uYWxpdHkpLCBnZW5kZXIgPSBDT0FMRVNDRSg/LCBnZW5kZXIpLCBzZXJ2aWNlX3R5cGUgPSA/Il0sIFsiLT5leGVjdXRlKFskYWdlLCAkbmF0aW9uYWxpdHksICRzZXJ2aWNlVHlwZSwgJGV4cGVyaWVuY2UiLCAiLT5leGVjdXRlKFskYWdlLCAkbmF0aW9uYWxpdHksICRnZW5kZXIsICRzZXJ2aWNlVHlwZSwgJGV4cGVyaWVuY2UiXSwgWyJJTlNFUlQgSU5UTyBiZW5lZmljaWFyeV9wcm9maWxlcyAodXNlcl9pZCwgYWdlLCBuYXRpb25hbGl0eSkgVkFMVUVTICg/LCA/LCA/KVxuICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgT04gRFVQTElDQVRFIEtFWSBVUERBVEUgYWdlID0gVkFMVUVTKGFnZSksIG5hdGlvbmFsaXR5ID0gVkFMVUVTKG5hdGlvbmFsaXR5KScpXG4gICAgICAgICAgICAgICAgICAgIC0+ZXhlY3V0ZShbJGlkLCAkYWdlLCAkbmF0aW9uYWxpdHldKTsiLCAiSU5TRVJUIElOVE8gYmVuZWZpY2lhcnlfcHJvZmlsZXMgKHVzZXJfaWQsIGFnZSwgbmF0aW9uYWxpdHksIGdlbmRlcikgVkFMVUVTICg/LCA/LCA/LCA/KVxuICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgT04gRFVQTElDQVRFIEtFWSBVUERBVEUgYWdlID0gVkFMVUVTKGFnZSksIG5hdGlvbmFsaXR5ID0gVkFMVUVTKG5hdGlvbmFsaXR5KSwgZ2VuZGVyID0gQ09BTEVTQ0UoPywgZ2VuZGVyKScpXG4gICAgICAgICAgICAgICAgICAgIC0+ZXhlY3V0ZShbJGlkLCAkYWdlLCAkbmF0aW9uYWxpdHksICRnZW5kZXIgPz8gJ3Vuc3BlY2lmaWVkJywgJGdlbmRlcl0pOyJdLCBbIlNFTEVDVCBpZCwgcGFzc3dvcmQsIGlzX2FjdGl2ZSBGUk9NIHVzZXJzIFdIRVJFIHBob25lID0gPyBMSU1JVCAxIiwgIlNFTEVDVCBpZCwgcGFzc3dvcmQsIGlzX2FjdGl2ZSwgZGVhY3RpdmF0aW9uX3JlYXNvbiBGUk9NIHVzZXJzIFdIRVJFIHBob25lID0gPyBMSU1JVCAxIl0sIFsiICAgICAgICBpZiAoKGludCkkcm93Wydpc19hY3RpdmUnXSAhPT0gMSkge1xuIiwgIiAgICAgICAgaWYgKChpbnQpJHJvd1snaXNfYWN0aXZlJ10gIT09IDEgJiYgKCRyb3dbJ2RlYWN0aXZhdGlvbl9yZWFzb24nXSA/PyAnJykgPT09ICdsb3dfcmF0aW5nJykge1xuICAgICAgICAgICAgUmVzcG9uc2U6Ompzb24oNDAzLCBbJ3N1Y2Nlc3MnID0+IGZhbHNlLCAnZXJyb3InID0+IFsnY29kZScgPT4gJ0FDQ09VTlRfQkFOTkVEX0xPV19SQVRJTkcnLCAnbWVzc2FnZScgPT4gJ9iq2YUg2K3YuNixINit2LPYp9io2YMg2KjYs9io2Kgg2KfZhtiu2YHYp9i2INiq2YLZitmK2YXYp9iqINiu2K/Zhdin2KrZg9iMINiq2YjYp9i12YQg2YXYuSDYpdiv2KfYsdipINin2YTZhdmG2LXYqSddXSk7XG4gICAgICAgIH1cbiAgICAgICAgaWYgKChpbnQpJHJvd1snaXNfYWN0aXZlJ10gIT09IDEpIHtcbiJdLCBbIiAgICAgICAgICAgIEFORCB1LnVzZXJfdHlwZSA9ID9cbiAgICAgICAgICAgIExJTUlUIDEnIiwgIiAgICAgICAgICAgIEFORCB1LnVzZXJfdHlwZSA9ID9cbiAgICAgICAgICAgIEFORCB1LmlzX2FjdGl2ZSA9IDFcbiAgICAgICAgICAgIExJTUlUIDEnIl0sIFsiICAgICAgICAgICAgICAgQU5EIHVzZXJfdHlwZSA9ID9cbiAgICAgICAgICAgICBMSU1JVCAxJyIsICIgICAgICAgICAgICAgICBBTkQgdXNlcl90eXBlID0gP1xuICAgICAgICAgICAgICAgQU5EIGlzX2FjdGl2ZSA9IDFcbiAgICAgICAgICAgICBMSU1JVCAxJyJdXSwgIlNlcnZpY2VzIjogW1sicC5yYXRpbmdzX2NvdW50IEFTIHByb3ZpZGVyX3JhdGluZ3NfY291bnRcbiIsICJwLnJhdGluZ3NfY291bnQgQVMgcHJvdmlkZXJfcmF0aW5nc19jb3VudCwgcC5nZW5kZXIgQVMgcHJvdmlkZXJfZ2VuZGVyXG4iXSwgWyIgICAgICAgICAgICAncHJvdmlkZXJSYXRpbmdzQ291bnQnID0+IChpbnQpJHJvd1sncHJvdmlkZXJfcmF0aW5nc19jb3VudCddLFxuIiwgIiAgICAgICAgICAgICdwcm92aWRlclJhdGluZ3NDb3VudCcgPT4gKGludCkkcm93Wydwcm92aWRlcl9yYXRpbmdzX2NvdW50J10sXG4gICAgICAgICAgICAncHJvdmlkZXJHZW5kZXInID0+ICRyb3dbJ3Byb3ZpZGVyX2dlbmRlciddID8/ICd1bnNwZWNpZmllZCcsXG4iXSwgWyInIFdIRVJFIChzLmlzX2FjdGl2ZSA9IDEgT1Igcy5wcm92aWRlcl9pZCA9ID8pJyIsICInIFdIRVJFICgocy5pc19hY3RpdmUgPSAxIEFORCB1LmlzX2FjdGl2ZSA9IDEpIE9SIHMucHJvdmlkZXJfaWQgPSA/KSciXV19'), true);

$ok = true;
foreach ($pairs as $name => $list) {
    $file = "$dir/$name.php";
    $src = file_get_contents($file);
    if ($src === false) { echo "❌ ما لقيت $file\n"; $ok = false; continue; }
    if (str_contains($src, 'p_gender') || str_contains($src, 'provider_gender')) {
        echo "ℹ️  $name.php متعدّل من قبل، ما سويت شي\n";
        continue;
    }
    $new = $src;
    foreach ($list as $i => [$from, $to]) {
        $count = substr_count($new, $from);
        if ($count !== 1) {
            echo "❌ $name.php: التعديل رقم " . ($i + 1) . " ما انطبق ($count)\n";
            $ok = false;
            continue 2;
        }
        $new = str_replace($from, $to, $new);
    }
    copy($file, "$file.bak-gender");
    file_put_contents($file, $new);
    $lint = shell_exec('php -l ' . escapeshellarg($file) . ' 2>&1');
    if (!is_string($lint) || !str_contains($lint, 'No syntax errors')) {
        copy("$file.bak-gender", $file);
        echo "❌ $name.php فيه خطأ، رجّعت الملف الأصلي\n$lint\n";
        $ok = false;
        continue;
    }
    echo "✅ $name.php تعدّل\n";
}
echo $ok ? "تم ✅\n" : "فيه مشكلة ❌ صوّري الشاشة\n";
exit($ok ? 0 : 1);
