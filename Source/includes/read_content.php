<?php
# Description: Read a named RCFF v2 statement, preserving line endings inside its body.
/*
PARAMETERS:
- name, var_02a801ea_name_str, required, string
*/
function fun_02a801ea_read_content($var_02a801ea_name_str) { // Resolve the extension from the supplied base name.
    if (preg_match('/\A[\p{L}\p{N}_]+(?: [\p{L}\p{N}_]+)*\z/u', $var_02a801ea_name_str) !== 1) { // Keep lookups inside the content folder.
        return FALSE; // Reject unsupported filename characters.
    }
    $var_02a801ea_base_str = dirname(__DIR__) . '/Content Files/' . $var_02a801ea_name_str; // Resolve a base name without an extension.
    $var_02a801ea_path_str = ''; // Require exactly one match.
    foreach (array('.cont', '.txt') as $var_02a801ea_extension_str) { // Accept either RCFF extension.
        $var_02a801ea_candidate_str = $var_02a801ea_base_str . $var_02a801ea_extension_str; // Construct the candidate path.
        if (is_link($var_02a801ea_candidate_str) === TRUE) { // Do not follow redirected statements.
            return FALSE; // Reject a linked source.
        }
        if (is_file($var_02a801ea_candidate_str) === TRUE) { // Select a regular file.
            if ($var_02a801ea_path_str !== '') { // Refuse two sources for the same name.
                return FALSE; // Report ambiguous extensions.
            }
            $var_02a801ea_path_str = $var_02a801ea_candidate_str; // Retain the single matching path.
        }
    }
    if ($var_02a801ea_path_str === '') { // No matching source exists.
        return FALSE; // Signal a missing import.
    }
    $var_02a801ea_raw_str = @file_get_contents($var_02a801ea_path_str); // Read the entire statement in binary mode.
    if ($var_02a801ea_raw_str === FALSE) { // Stop on an unreadable source.
        return FALSE; // Propagate the read failure.
    }
    $var_02a801ea_lines_arr = preg_split('/(\r\n|\r|\n)/', $var_02a801ea_raw_str, -1, PREG_SPLIT_DELIM_CAPTURE); // Keep every separator at an odd index.
    $var_02a801ea_count_num = count($var_02a801ea_lines_arr); // Bound all delimiter searches.
    $var_02a801ea_fields_arr = array(); // Collect fields independent of their order.
    $var_02a801ea_ids_arr = array(); // Track unique quote identifiers.
    for ($var_02a801ea_i_num = 0; $var_02a801ea_i_num < $var_02a801ea_count_num; $var_02a801ea_i_num += 2) { // Process a field at a time.
        $var_02a801ea_line_str = $var_02a801ea_lines_arr[$var_02a801ea_i_num]; // Field lines exclude their own terminator.
        if ($var_02a801ea_line_str === '') { // Permit blank lines between fields.
            continue; // Advance to the next field.
        }
        $var_02a801ea_pair_arr = explode(':', $var_02a801ea_line_str, 2); // Keep colons in the value.
        $var_02a801ea_label_str = $var_02a801ea_pair_arr[0]; // Identify the current entry.
        if (count($var_02a801ea_pair_arr) !== 2 || $var_02a801ea_label_str === '' || isset($var_02a801ea_fields_arr[$var_02a801ea_label_str]) === TRUE) { // Require unambiguous labels.
            return FALSE; // Reject a malformed or repeated field.
        }
        if ($var_02a801ea_pair_arr[1] !== '') { // A single-line value excludes its one terminating line ending.
            if ($var_02a801ea_pair_arr[1][0] !== ' ') { // Require the field separator.
                return FALSE; // Reject a missing space after the colon.
            }
            $var_02a801ea_fields_arr[$var_02a801ea_label_str] = substr($var_02a801ea_pair_arr[1], 1); // Keep all remaining spaces.
            continue; // Advance past the single-line entry.
        }
        $var_02a801ea_i_num += 2; // Move to the opening delimiter.
        $var_02a801ea_tag_str = $var_02a801ea_lines_arr[$var_02a801ea_i_num] ?? ''; // Treat missing quotes as invalid.
        if (preg_match('/\A"(?:&[a-z0-9]+)?\z/', $var_02a801ea_tag_str) !== 1 || isset($var_02a801ea_ids_arr[$var_02a801ea_tag_str]) === TRUE) { // Check RCFF tag syntax.
            return FALSE; // Reject invalid or reused delimiters.
        }
        if ($var_02a801ea_tag_str !== '"') { // Plain quotes may be repeated.
            $var_02a801ea_ids_arr[$var_02a801ea_tag_str] = TRUE; // Reserve the identifier within this file.
        }
        $var_02a801ea_first_num = $var_02a801ea_i_num + 2; // Locate the first content line.
        $var_02a801ea_i_num = $var_02a801ea_first_num; // Scan for an exact matching terminator.
        while ($var_02a801ea_i_num < $var_02a801ea_count_num && $var_02a801ea_lines_arr[$var_02a801ea_i_num] !== $var_02a801ea_tag_str) { // Embedded labels and other tags are literal.
            $var_02a801ea_i_num += 2; // Advance one line and its separator.
        }
        if ($var_02a801ea_i_num >= $var_02a801ea_count_num) { // Refuse an unterminated entry.
            return FALSE; // Reject the unfinished field.
        }
        $var_02a801ea_length_num = max(0, $var_02a801ea_i_num - $var_02a801ea_first_num - 1); // Omit exactly the separator before the closing quote.
        $var_02a801ea_fields_arr[$var_02a801ea_label_str] = implode('', array_slice($var_02a801ea_lines_arr, $var_02a801ea_first_num, $var_02a801ea_length_num)); // Rejoin original bytes.
    }
    if (isset($var_02a801ea_fields_arr['Name'], $var_02a801ea_fields_arr['Content']) === FALSE || $var_02a801ea_fields_arr['Name'] === '') { // Require both standard fields.
        return FALSE; // Reject incomplete metadata.
    }
    return $var_02a801ea_fields_arr['Content']; // Discard all metadata.
}
