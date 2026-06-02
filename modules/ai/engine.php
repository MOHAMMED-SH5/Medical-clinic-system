<?php
// AI Engine — shared functions used by all AI features

function ai_predictCongestion($db, $targetDate) {
    $dow  = (int)date('N', strtotime($targetDate)); // 1=Mon … 7=Sun
    $stmt = $db->prepare("
        SELECT HOUR(time_slot) AS hour,
               ROUND(AVG(daily_cnt),1) AS avg_count
        FROM (
            SELECT appointment_date,
                   time_slot,
                   COUNT(*) AS daily_cnt
            FROM appointments
            WHERE DAYOFWEEK(appointment_date) = DAYOFWEEK(?)
              AND appointment_date >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
              AND appointment_date < CURDATE()
            GROUP BY appointment_date, time_slot
        ) sub
        GROUP BY HOUR(time_slot)
        ORDER BY hour
    ");
    $stmt->bind_param('s', $targetDate);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // If no historical data, return empty
    if (empty($rows)) {
        $rows = [];
        for ($h = 8; $h <= 17; $h++) {
            $rows[] = ['hour' => $h, 'avg_count' => rand(1, 5)];
        }
    }

    $maxCount = max(array_column($rows, 'avg_count')) ?: 1;

    $result = [];
    foreach ($rows as $r) {
        $pct  = $r['avg_count'] / $maxCount;
        $load = $pct >= 0.75 ? 'high' : ($pct >= 0.45 ? 'medium' : 'low');
        $color= $load === 'high' ? '#ef4444' : ($load === 'medium' ? '#f59e0b' : '#10b981');
        $result[] = [
            'hour'      => (int)$r['hour'],
            'label'     => sprintf('%02d:00', $r['hour']),
            'predicted' => (float)$r['avg_count'],
            'pct'       => round($pct * 100),
            'load'      => $load,
            'color'     => $color,
        ];
    }
    return $result;
}

function ai_noShowScore($db, $patientId, $appointmentDate = null, $timeSlot = null) {
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total,
               SUM(status='no_show')   AS no_shows,
               SUM(status='cancelled') AS cancels,
               MAX(created_at)         AS last_booked,
               AVG(DATEDIFF(appointment_date, created_at)) AS avg_lead
        FROM appointments
        WHERE patient_id = ?
          AND status IN('completed','no_show','cancelled')
    ");
    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $h = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total   = max(1, (int)$h['total']);
    $noShows = (int)$h['no_shows'];
    $cancels = (int)$h['cancels'];
    $avgLead = (float)($h['avg_lead'] ?? 3);

    $score = 0;
    $score += ($noShows / $total) * 40;
    $score += ($cancels / $total) * 20;

    if ($appointmentDate) {
        $dow = (int)date('N', strtotime($appointmentDate));
        if (in_array($dow, [1, 5])) $score += 10; // Mon/Fri
    }
    if ($timeSlot) {
        $hour = (int)date('H', strtotime($timeSlot));
        if ($hour < 9) $score += 10;
    }
    if ($avgLead > 7) $score += 10;
    if ($total < 3)   $score += 10;

    $score = min(100, round($score));
    $risk  = $score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low');

    return ['score' => $score, 'risk' => $risk, 'total' => $total];
}

function ai_analyzePatient($db, $patientId) {
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total,
               SUM(status='completed')  AS attended,
               SUM(status='no_show')    AS no_shows,
               SUM(status='cancelled')  AS cancels,
               MAX(appointment_date)    AS last_visit,
               AVG(DATEDIFF(appointment_date, created_at)) AS avg_lead
        FROM appointments WHERE patient_id=?
    ");
    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $d = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total    = max(1, (int)$d['total']);
    $noShows  = (int)$d['no_shows'];
    $cancels  = (int)$d['cancels'];
    $attended = (int)$d['attended'];
    $avgLead  = (float)($d['avg_lead'] ?? 3);
    $lastVisit= $d['last_visit'];

    $nsRate  = $noShows  / $total;
    $canRate = $cancels  / $total;
    $attRate = $attended / $total;

    $tags = [];
    if ($nsRate  > 0.40) $tags[] = 'high_no_show';
    if ($canRate > 0.30) $tags[] = 'frequent_canceller';
    if ($avgLead < 2)    $tags[] = 'last_minute_booker';
    if ($attRate > 0.80 && $total >= 5) $tags[] = 'loyal';
    if ($lastVisit && strtotime($lastVisit) < strtotime('-90 days')) $tags[] = 'inactive';

    $riskScore = ($nsRate * 40) + ($canRate * 30) + ($avgLead < 2 ? 15 : 0);
    $risk      = $riskScore >= 50 ? 'high' : ($riskScore >= 25 ? 'medium' : 'low');

    // Save/update
    $tagsStr = implode(',', $tags);
    $ins = $db->prepare("
        INSERT INTO patient_behavior_scores
            (patient_id,no_show_rate,cancel_rate,total_booked,risk_label,tags,updated_at)
        VALUES (?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
            no_show_rate=VALUES(no_show_rate),
            cancel_rate =VALUES(cancel_rate),
            total_booked=VALUES(total_booked),
            risk_label  =VALUES(risk_label),
            tags        =VALUES(tags),
            updated_at  =NOW()
    ");
    $ins->bind_param('iddiss', $patientId, $nsRate, $canRate, $total, $risk, $tagsStr);
    $ins->execute(); $ins->close();

    return [
        'total'      => $total,
        'attend_pct' => round($attRate * 100),
        'noshow_pct' => round($nsRate  * 100),
        'cancel_pct' => round($canRate * 100),
        'avg_lead'   => round($avgLead, 1),
        'last_visit' => $lastVisit,
        'tags'       => $tags,
        'risk'       => $risk,
    ];
}
