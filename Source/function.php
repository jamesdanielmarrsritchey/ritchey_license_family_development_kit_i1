<?php
# Description: Build the complete set of legal documents after checking every destination and import.
/*
PARAMETERS:
- display_errors, var_0710bff1_display_errors_boo, optional, boolean
*/
if (function_exists('fun_0710bff1_build_license_family') === FALSE) { // Allow repeated inclusion.
function fun_0710bff1_build_license_family($var_0710bff1_display_errors_boo = NULL) { // Default to silent operation.
    if ($var_0710bff1_display_errors_boo !== NULL && is_bool($var_0710bff1_display_errors_boo) === FALSE) { // Only accept explicit switches.
        return FALSE; // Invalid options must never start a build.
    }
    $var_0710bff1_root_str = dirname(__DIR__); // Anchor every path to the installation.
    require_once __DIR__ . '/includes/read_content.php'; // Parse reusable statements.
    require_once __DIR__ . '/includes/output.writer.php'; // Isolate filesystem changes.
    $var_0710bff1_queue_arr = array(''); // Start at the root of the template tree.
    $var_0710bff1_outputs_arr = array(); // Map relative filenames to finished documents.
    $var_0710bff1_cache_arr = array(); // Read each statement once per batch.
    $var_0710bff1_error_str = ''; // Save the first error for optional display.
    while (count($var_0710bff1_queue_arr) > 0) { // Visit each queued folder without recursion limits.
        $var_0710bff1_folder_str = array_pop($var_0710bff1_queue_arr); // Relative folders include a trailing separator.
        $var_0710bff1_entries_arr = @scandir(__DIR__ . '/Templates/' . $var_0710bff1_folder_str); // Include hidden files.
        if ($var_0710bff1_entries_arr === FALSE) { // An incomplete scan invalidates the batch.
            $var_0710bff1_error_str = 'Cannot list Source/Templates/' . $var_0710bff1_folder_str; // Identify the unreadable folder.
            break; // End the scan before writing.
        }
        foreach ($var_0710bff1_entries_arr as $var_0710bff1_entry_str) { // Check each item before reading it.
            if ($var_0710bff1_entry_str === '.' || $var_0710bff1_entry_str === '..') { // Ignore directory aliases.
                continue; // Skip this directory alias.
            }
            $var_0710bff1_relative_str = $var_0710bff1_folder_str . $var_0710bff1_entry_str; // Preserve the full relative path.
            $var_0710bff1_source_str = __DIR__ . '/Templates/' . $var_0710bff1_relative_str; // Locate the template.
            $var_0710bff1_target_str = $var_0710bff1_root_str . '/Content/' . $var_0710bff1_relative_str; // Match its output.
            if (is_link($var_0710bff1_source_str) === TRUE || is_link($var_0710bff1_target_str) === TRUE) { // Avoid loops or redirection.
                $var_0710bff1_error_str = 'Symbolic link in template or destination tree at ' . $var_0710bff1_relative_str; // Identify the redirected entry.
                break 2; // Stop both directory loops.
            }
            if (is_dir($var_0710bff1_source_str) === TRUE) { // Mirror folders when their files are written.
                $var_0710bff1_queue_arr[] = $var_0710bff1_relative_str . '/'; // Schedule this subtree.
                continue; // Skip file handling for folders.
            }
            if (file_exists($var_0710bff1_target_str) === TRUE) { // Abort before any write.
                $var_0710bff1_error_str = 'Output already exists at ' . $var_0710bff1_target_str; // Identify the conflicting file.
                break 2; // Cancel the entire scan.
            }
            if (is_file($var_0710bff1_source_str) === FALSE) { // Avoid devices and pipes.
                $var_0710bff1_error_str = 'Expected a regular template at ' . $var_0710bff1_source_str; // Report the unsupported entry.
                break 2; // Reject the batch.
            }
            $var_0710bff1_text_str = @file_get_contents($var_0710bff1_source_str); // Preserve literal bytes.
            if ($var_0710bff1_text_str === FALSE) { // Empty templates remain valid.
                $var_0710bff1_error_str = 'Cannot read ' . $var_0710bff1_source_str; // Include the failed source path.
                break 2; // Cancel the build.
            }
            $var_0710bff1_offset_num = 0; // Search only the original template.
            $var_0710bff1_result_str = ''; // Build the output without interpreting inserted text.
            while (($var_0710bff1_start_num = strpos($var_0710bff1_text_str, '(IMPORT:', $var_0710bff1_offset_num)) !== FALSE) { // Find the next marker.
                $var_0710bff1_end_num = strpos($var_0710bff1_text_str, ')', $var_0710bff1_start_num); // Stop at its first closing parenthesis.
                if ($var_0710bff1_end_num === FALSE || substr($var_0710bff1_text_str, $var_0710bff1_start_num, 9) !== '(IMPORT: ') { // Require the exact prefix.
                    $var_0710bff1_error_str = 'Malformed import in ' . $var_0710bff1_relative_str; // Identify the affected template.
                    break 3; // Leave the marker and directory loops.
                }
                $var_0710bff1_name_str = substr($var_0710bff1_text_str, $var_0710bff1_start_num + 9, $var_0710bff1_end_num - $var_0710bff1_start_num - 9); // Extract the base name.
                if (preg_match('/\A[\p{L}\p{N}_]+(?: [\p{L}\p{N}_]+)*\z/u', $var_0710bff1_name_str) !== 1) { // Reject paths and empty names.
                    $var_0710bff1_error_str = 'Invalid import name in ' . $var_0710bff1_relative_str . ' at byte ' . $var_0710bff1_start_num; // Show the byte offset for repair.
                    break 3; // Reject the whole batch.
                }
                if (isset($var_0710bff1_cache_arr[$var_0710bff1_name_str]) === FALSE) { // Resolve each distinct import once.
                    $var_0710bff1_value_str = fun_02a801ea_read_content($var_0710bff1_name_str); // Extract the body without metadata.
                    if ($var_0710bff1_value_str === FALSE) { // Fail the whole batch on an unusable statement.
                        $var_0710bff1_error_str = 'Missing, ambiguous or invalid Content File "' . $var_0710bff1_name_str . '" in ' . $var_0710bff1_relative_str; // Identify both the import and the template.
                        break 3; // Stop all scanning immediately.
                    }
                    $var_0710bff1_cache_arr[$var_0710bff1_name_str] = $var_0710bff1_value_str; // Retain the extracted body only.
                }
                $var_0710bff1_result_str .= substr($var_0710bff1_text_str, $var_0710bff1_offset_num, $var_0710bff1_start_num - $var_0710bff1_offset_num) . $var_0710bff1_cache_arr[$var_0710bff1_name_str]; // Copy preceding bytes and insert.
                $var_0710bff1_offset_num = $var_0710bff1_end_num + 1; // Adjacent markers are valid.
            }
            $var_0710bff1_outputs_arr[$var_0710bff1_relative_str] = $var_0710bff1_result_str . substr($var_0710bff1_text_str, $var_0710bff1_offset_num); // Include all trailing bytes.
        }
    }
    if ($var_0710bff1_error_str === '') { // Only a fully prepared batch may enter the writer.
        $var_0710bff1_error_str = fun_2ab85b79_write_outputs($var_0710bff1_root_str . '/Content', $var_0710bff1_outputs_arr); // Submit the complete batch for exclusive creation.
    }
    if ($var_0710bff1_error_str !== '' && $var_0710bff1_display_errors_boo === TRUE) { // Stay silent unless requested.
        echo $var_0710bff1_error_str . PHP_EOL; // Print the diagnostic on its own line.
    }
    return $var_0710bff1_error_str === ''; // Report success as a boolean.
}
}
