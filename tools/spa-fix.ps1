# Makes the existing pages safe for single-page navigation (no full reload).
# Run from the project root (the folder that contains "artisan"):
#     powershell -ExecutionPolicy Bypass -File tools\spa-fix.ps1
#
# It changes two small things inside resources\views\**\*.blade.php:
#   1) top-level "const TPL / TYPES / csrf ..." becomes "var ..."  (a page opened twice must not redeclare it)
#   2) the Razorpay and Facebook <script src> tags get  data-navigate-once  (load them only once)
$utf8 = New-Object System.Text.UTF8Encoding($false)
Get-ChildItem resources\views -Recurse -Filter *.blade.php | ForEach-Object {
    $old = [System.IO.File]::ReadAllText($_.FullName)
    $new = [regex]::Replace($old, '\bconst (TPL|TYPES|TEAM|PIPES|FLOWS|TOPICS|csrf)\b', 'var $1')
    $new = $new.Replace('<script src="https://checkout.razorpay.com/v1/checkout.js"></script>', '<script src="https://checkout.razorpay.com/v1/checkout.js" data-navigate-once></script>')
    $new = $new.Replace('<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>', '<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js" data-navigate-once></script>')
    if ($new -ne $old) {
        [System.IO.File]::WriteAllText($_.FullName, $new, $utf8)
        Write-Host "fixed  $($_.FullName.Replace((Get-Location).Path + '\', ''))"
    }
}
Write-Host "done"
