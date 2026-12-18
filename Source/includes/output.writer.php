<?php
# Description: Writes folders and files under Content. Returns an empty string on success or an error message.
/*
PARAMETERS:
- root, var_2ab85b79_root_str, required, folder
- outputs, var_2ab85b79_outputs_arr, required, array
*/
function fun_2ab85b79_write_outputs($var_2ab85b79_root_str, $var_2ab85b79_outputs_arr) { // Accept the output directory and prepared relative paths.
    clearstatcache(); // Recheck destinations even if another build ran in this process.
    $var_2ab85b79_folders_arr = array($var_2ab85b79_root_str => TRUE); // List each required directory once, parents first.
    foreach ($var_2ab85b79_outputs_arr as $var_2ab85b79_relative_str => $var_2ab85b79_data_str) { // Inspect the entire batch before changing the filesystem.
        $var_2ab85b79_parts_arr = explode('/', (string) $var_2ab85b79_relative_str); // Split only on the separator used by the scanner.
        $var_2ab85b79_path_str = $var_2ab85b79_root_str; // Begin at the designated Content directory.
        foreach ($var_2ab85b79_parts_arr as $var_2ab85b79_index_num => $var_2ab85b79_part_str) { // Inspect every component, including parent directories.
            if (in_array($var_2ab85b79_part_str, array('', '.', '..'), TRUE) === TRUE || (DIRECTORY_SEPARATOR === '\\' && strpbrk($var_2ab85b79_part_str, "\\:\0") !== FALSE)) { // Reject traversal and alternate Windows separators.
                return 'Invalid destination path ' . $var_2ab85b79_relative_str; // Reject this path before any write.
            }
            $var_2ab85b79_path_str .= '/' . $var_2ab85b79_part_str; // Extend the path by one validated component.
            if ($var_2ab85b79_index_num < count($var_2ab85b79_parts_arr) - 1) { // Only parents need directories.
                $var_2ab85b79_folders_arr[$var_2ab85b79_path_str] = TRUE; // Record this parent once.
            }
        }
        if (file_exists($var_2ab85b79_path_str) === TRUE || is_link($var_2ab85b79_path_str) === TRUE) { // Include broken links in the conflict check.
            return 'Output already exists at ' . $var_2ab85b79_path_str; // Preserve the existing destination.
        }
    }
    foreach ($var_2ab85b79_folders_arr as $var_2ab85b79_folder_str => $var_2ab85b79_unused_boo) { // Reject blocked parent paths before creating any directories.
        if (is_link($var_2ab85b79_folder_str) === TRUE || (file_exists($var_2ab85b79_folder_str) === TRUE && is_dir($var_2ab85b79_folder_str) === FALSE)) { // Allow only real directories or absent paths.
            return 'Invalid output folder ' . $var_2ab85b79_folder_str; // Report the blocked parent without creating anything.
        }
    }
    $var_2ab85b79_created_arr = array(); // Record only files successfully opened by this call.
    $var_2ab85b79_made_arr = array(); // Remember newly created folders separately from existing ones.
    $var_2ab85b79_error_str = ''; // Keep the first failure for the caller.
    foreach ($var_2ab85b79_folders_arr as $var_2ab85b79_folder_str => $var_2ab85b79_unused_boo) { // Parents are created before their children.
        if (is_dir($var_2ab85b79_folder_str) === FALSE) { // Leave existing directories alone.
            if (@mkdir($var_2ab85b79_folder_str, 0777) === FALSE) { // Respect the process umask and do not create untracked parents.
                $var_2ab85b79_error_str = 'Cannot create folder ' . $var_2ab85b79_folder_str; // Identify the failed directory.
                break; // Skip file creation and enter cleanup.
            }
            $var_2ab85b79_made_arr[] = $var_2ab85b79_folder_str; // Only these empty directories are eligible for cleanup.
        }
    }
    if ($var_2ab85b79_error_str === '') { // All folders must be ready before the first document is opened.
        foreach ($var_2ab85b79_outputs_arr as $var_2ab85b79_relative_str => $var_2ab85b79_data_str) { // Publish only previously validated documents.
            $var_2ab85b79_path_str = $var_2ab85b79_root_str . '/' . $var_2ab85b79_relative_str; // Use the template filename and relative folder.
            $var_2ab85b79_handle_uns = @fopen($var_2ab85b79_path_str, 'xb'); // Exclusive binary creation fails if another process created this path.
            if ($var_2ab85b79_handle_uns === FALSE) { // Never retry with a truncating mode.
                $var_2ab85b79_error_str = 'Cannot create new file ' . $var_2ab85b79_path_str; // Record the path that could not be reserved.
                break; // Stop creating documents and begin rollback.
            }
            $var_2ab85b79_created_arr[] = $var_2ab85b79_path_str; // Include this file in rollback even if its write is incomplete.
            $var_2ab85b79_bytes_num = @fwrite($var_2ab85b79_handle_uns, $var_2ab85b79_data_str); // Write exact bytes without adding a newline.
            $var_2ab85b79_flushed_boo = @fflush($var_2ab85b79_handle_uns); // Detect buffered write failures.
            $var_2ab85b79_closed_boo = @fclose($var_2ab85b79_handle_uns); // Release the handle before checking or removing the file.
            if ($var_2ab85b79_bytes_num !== strlen($var_2ab85b79_data_str) || $var_2ab85b79_flushed_boo !== TRUE || $var_2ab85b79_closed_boo !== TRUE) { // Treat a short write as failure.
                $var_2ab85b79_error_str = 'Incomplete write to ' . $var_2ab85b79_path_str; // Identify the possibly truncated document.
                break; // Start cleanup with the incomplete file tracked.
            }
        }
    }
    if ($var_2ab85b79_error_str !== '') { // Attempt rollback after an unexpected filesystem error.
        foreach ($var_2ab85b79_created_arr as $var_2ab85b79_path_str) { // Never remove a file that failed exclusive creation.
            if (@unlink($var_2ab85b79_path_str) === FALSE) { // Report any incomplete cleanup.
                $var_2ab85b79_error_str .= PHP_EOL . 'Could not remove ' . $var_2ab85b79_path_str; // List the file for manual inspection.
            }
        }
        foreach (array_reverse($var_2ab85b79_made_arr) as $var_2ab85b79_folder_str) { // Remove child directories before their parents.
            if (@rmdir($var_2ab85b79_folder_str) === FALSE) { // Only empty directories can be removed.
                $var_2ab85b79_error_str .= PHP_EOL . 'Could not remove folder ' . $var_2ab85b79_folder_str; // List the directory left in place.
            }
        }
    }
    return $var_2ab85b79_error_str; // Let the public function decide whether to display errors.
}
