$start_time = date("Y-m-d H:i:s");

if ($package['duration_unit'] == 'minutes') {
    $end_time = date("Y-m-d H:i:s", strtotime("+{$package['duration_value']} minutes"));
} elseif ($package['duration_unit'] == 'hours') {
    $end_time = date("Y-m-d H:i:s", strtotime("+{$package['duration_value']} hours"));
} else {
    $end_time = date("Y-m-d H:i:s", strtotime("+{$package['duration_value']} days"));
}
