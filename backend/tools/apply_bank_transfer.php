<?php
/**
 * تعديل ملفات السيرفر لإضافة بيانات التحويل البنكي لمقدم الخدمة:
 *  - Auth.php: مقدم الخدمة يحفظ اسم البنك والآيبان واسم صاحب الحساب في ملفه
 *  - Bookings.php: تظهر بيانات التحويل للمستفيد بعد تأكيد الحجز فقط
 *
 * التشغيل على السيرفر:
 *   php apply_bank_transfer.php ~/www/php_backend/src
 *
 * يسوي نسخة احتياطية لكل ملف (.bak-bank) قبل التعديل،
 * ويرجّع النسخة الأصلية تلقائياً إذا صار خطأ.
 */
declare(strict_types=1);

$dir = rtrim($argv[1] ?? '', '/');
if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "اكتبي مسار مجلد src\n"); exit(1); }

$pairs = json_decode(base64_decode('eyJBdXRoIjogW1siICAgICAgICAgICAgICAgICAgICBwLmF2ZXJhZ2VfcmF0aW5nLCBwLnJhdGluZ3NfY291bnRcbiAgICAgICAgICAgICBGUk9NIHVzZXJzIHUiLCAiICAgICAgICAgICAgICAgICAgICBwLmF2ZXJhZ2VfcmF0aW5nLCBwLnJhdGluZ3NfY291bnQsIHAuYmFua19uYW1lLCBwLmliYW4sIHAuYWNjb3VudF9ob2xkZXJcbiAgICAgICAgICAgICBGUk9NIHVzZXJzIHUiXSwgWyIgICAgICAgICAgICAgICAgJ3Jldmlld3NDb3VudCcgPT4gKGludCkkcm93WydyYXRpbmdzX2NvdW50J10sXG4iLCAiICAgICAgICAgICAgICAgICdyZXZpZXdzQ291bnQnID0+IChpbnQpJHJvd1sncmF0aW5nc19jb3VudCddLFxuICAgICAgICAgICAgICAgICdiYW5rTmFtZScgPT4gJHJvd1snYmFua19uYW1lJ10gPz8gJycsXG4gICAgICAgICAgICAgICAgJ2liYW4nID0+ICRyb3dbJ2liYW4nXSA/PyAnJyxcbiAgICAgICAgICAgICAgICAnYWNjb3VudEhvbGRlcicgPT4gJHJvd1snYWNjb3VudF9ob2xkZXInXSA/PyAnJyxcbiJdLCBbIiAgICBwdWJsaWMgc3RhdGljIGZ1bmN0aW9uIHVwZGF0ZVByb2ZpbGUoKTogbmV2ZXJcbiIsICIgICAgLyoqINio2YrYp9mG2KfYqiDYp9mE2KrYrdmI2YrZhCDYp9mE2KjZhtmD2Yog2YTZhdmC2K/ZhSDYp9mE2K7Yr9mF2KkgKNin2K7YqtmK2KfYsdmK2KkpOiDYp9iz2YUg2KfZhNio2YbZg9iMINin2YTYotmK2KjYp9mG2Iwg2KfYs9mFINi12KfYrdioINin2YTYrdiz2KfYqCAqL1xuICAgIHByaXZhdGUgc3RhdGljIGZ1bmN0aW9uIGJhbmtJbmZvKGFycmF5ICRkYXRhKTogYXJyYXlcbiAgICB7XG4gICAgICAgICRpYmFuID0gc3RydG91cHBlcihwcmVnX3JlcGxhY2UoJy9cXHMrLycsICcnLCAoc3RyaW5nKSgkZGF0YVsnaWJhbiddID8/ICcnKSkpO1xuICAgICAgICBpZiAoJGliYW4gPT09ICcnKSByZXR1cm4gW251bGwsIG51bGwsIG51bGxdO1xuICAgICAgICBpZiAoIXByZWdfbWF0Y2goJy9eU0FbMC05XXsyMn0kLycsICRpYmFuKSkgc2VsZjo6aW52YWxpZCgn2LHZgtmFINin2YTYotmK2KjYp9mGINi62YrYsSDYtdit2YrYrdiMINmE2KfYstmFINmK2KjYr9ijINio2YAgU0Eg2YjYqNi52K/ZhyAyMiDYsdmC2YUnKTtcbiAgICAgICAgJGJhbmsgPSBzZWxmOjpmaWVsZCgkZGF0YSwgJ2JhbmtOYW1lJywgMiwgMTAwKTtcbiAgICAgICAgJGhvbGRlciA9IHNlbGY6OmZpZWxkKCRkYXRhLCAnYWNjb3VudEhvbGRlcicsIDIsIDE1MCk7XG4gICAgICAgIHJldHVybiBbJGJhbmssICRpYmFuLCAkaG9sZGVyXTtcbiAgICB9XG5cbiAgICBwdWJsaWMgc3RhdGljIGZ1bmN0aW9uIHVwZGF0ZVByb2ZpbGUoKTogbmV2ZXJcbiJdLCBbIiAgICAgICAgICAgICAgICBpZiAoJG1lWydwcm92aWRlcl9pZCddICE9PSBudWxsKSBzZWxmOjpzYXZlUHJvdmlkZXJMYW5ndWFnZXMoJGRiLCAoaW50KSRtZVsncHJvdmlkZXJfaWQnXSwgJGxhbmdzKTtcbiAgICAgICAgICAgIH0gZWxzZSB7XG4gICAgICAgICAgICAgICAgJGFnZSA9IFV0aWw6Om9wdEludCgkZGF0YSwgJ2FnZScsIDEsIDEyMCk7XG4gICAgICAgICAgICAgICAgJGRiLT5wcmVwYXJlKCdJTlNFUlQgSU5UTyBiZW5lZmljaWFyeV9wcm9maWxlcyAodXNlcl9pZCwgYWdlLCBuYXRpb25hbGl0eSwgZ2VuZGVyKSBWQUxVRVMgKD8sID8sID8sIENPQUxFU0NFKD8sIFxcJ3Vuc3BlY2lmaWVkXFwnKSkiLCAiICAgICAgICAgICAgICAgIGlmICgkbWVbJ3Byb3ZpZGVyX2lkJ10gIT09IG51bGwpIHNlbGY6OnNhdmVQcm92aWRlckxhbmd1YWdlcygkZGIsIChpbnQpJG1lWydwcm92aWRlcl9pZCddLCAkbGFuZ3MpO1xuICAgICAgICAgICAgICAgIGlmIChhcnJheV9rZXlfZXhpc3RzKCdpYmFuJywgJGRhdGEpKSB7XG4gICAgICAgICAgICAgICAgICAgIFskYmFua05hbWUsICRpYmFuLCAkaG9sZGVyXSA9IHNlbGY6OmJhbmtJbmZvKCRkYXRhKTtcbiAgICAgICAgICAgICAgICAgICAgJGRiLT5wcmVwYXJlKCdVUERBVEUgcHJvdmlkZXJzIFNFVCBiYW5rX25hbWUgPSA/LCBpYmFuID0gPywgYWNjb3VudF9ob2xkZXIgPSA/IFdIRVJFIHVzZXJfaWQgPSA/JylcbiAgICAgICAgICAgICAgICAgICAgICAgIC0+ZXhlY3V0ZShbJGJhbmtOYW1lLCAkaWJhbiwgJGhvbGRlciwgJGlkXSk7XG4gICAgICAgICAgICAgICAgfVxuICAgICAgICAgICAgfSBlbHNlIHtcbiAgICAgICAgICAgICAgICAkYWdlID0gVXRpbDo6b3B0SW50KCRkYXRhLCAnYWdlJywgMSwgMTIwKTtcbiAgICAgICAgICAgICAgICAkZGItPnByZXBhcmUoJ0lOU0VSVCBJTlRPIGJlbmVmaWNpYXJ5X3Byb2ZpbGVzICh1c2VyX2lkLCBhZ2UsIG5hdGlvbmFsaXR5LCBnZW5kZXIpIFZBTFVFUyAoPywgPywgPywgQ09BTEVTQ0UoPywgXFwndW5zcGVjaWZpZWRcXCcpKSJdXSwgIkJvb2tpbmdzIjogW1siICAgICAgICAgICAgICAgIHAuaWQgQVMgcHJvdmlkZXJfaWQsXG4iLCAiICAgICAgICAgICAgICAgIHAuaWQgQVMgcHJvdmlkZXJfaWQsIHAuYmFua19uYW1lLCBwLmliYW4sIHAuYWNjb3VudF9ob2xkZXIsXG4iXSwgWyIgICAgICAgICAgICAncmF0ZWQnID0+IChib29sKSRyb3dbJ3JhdGVkJ10sXG4gICAgICAgIF07IiwgIiAgICAgICAgICAgICdyYXRlZCcgPT4gKGJvb2wpJHJvd1sncmF0ZWQnXSxcbiAgICAgICAgICAgIC8vINio2YrYp9mG2KfYqiDYp9mE2KrYrdmI2YrZhCDYqti42YfYsSDYqNi52K8g2YXYpyDZitiq2KPZg9ivINin2YTYrdis2LIg2YHZgti3XG4gICAgICAgICAgICAncHJvdmlkZXJQYXltZW50JyA9PiBpbl9hcnJheSgkcm93WydzdGF0dXMnXSwgWydjb25maXJtZWQnLCAnY29tcGxldGVkJ10sIHRydWUpICYmICFlbXB0eSgkcm93WydpYmFuJ10pXG4gICAgICAgICAgICAgICAgPyBbJ2JhbmtOYW1lJyA9PiAkcm93WydiYW5rX25hbWUnXSwgJ2liYW4nID0+ICRyb3dbJ2liYW4nXSwgJ2FjY291bnRIb2xkZXInID0+ICRyb3dbJ2FjY291bnRfaG9sZGVyJ11dXG4gICAgICAgICAgICAgICAgOiBudWxsLFxuICAgICAgICBdOyJdXX0='), true);

$ok = true;
foreach ($pairs as $name => $list) {
    $file = "$dir/$name.php";
    $src = file_get_contents($file);
    if ($src === false) { echo "❌ ما لقيت $file\n"; $ok = false; continue; }
    if (str_contains($src, 'bank_name')) {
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
    copy($file, "$file.bak-bank");
    file_put_contents($file, $new);
    $lint = shell_exec('php -l ' . escapeshellarg($file) . ' 2>&1');
    if (!is_string($lint) || !str_contains($lint, 'No syntax errors')) {
        copy("$file.bak-bank", $file);
        echo "❌ $name.php فيه خطأ، رجّعت الملف الأصلي\n$lint\n";
        $ok = false;
        continue;
    }
    echo "✅ $name.php تعدّل\n";
}
echo $ok ? "تم ✅\n" : "فيه مشكلة ❌ صوّري الشاشة\n";
exit($ok ? 0 : 1);
