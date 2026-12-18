<?php
# Description: Run the development kit with diagnostic messages enabled.
require_once dirname(__DIR__) . '/Source/function.php'; // Load the public function relative to this script.
$var_06ad8511_success_boo = fun_0710bff1_build_license_family(TRUE); // Request details on failure.
if ($var_06ad8511_success_boo === FALSE) { // Signal failure to command-line callers.
    exit(1);
}
echo 'Build complete. See the Content folder.' . PHP_EOL; // Confirm a successful build.
