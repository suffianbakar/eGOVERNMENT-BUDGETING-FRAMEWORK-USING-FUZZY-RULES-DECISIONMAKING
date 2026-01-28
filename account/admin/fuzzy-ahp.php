<?php
class FuzzyAHP {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    // main calculation function
    public function calculate($financialaid_id, $income, $dependents, $emp_string) {
        
        // get config from DB
        $config = $this->getConfig($financialaid_id);
        
        // default config if none found
        if (!$config) {
            $config = [
                'income_low_max' => 5250, 'income_mid_max' => 12000, 'income_high_min' => 12001,
                'weight_income' => 0.5, 'weight_dependent' => 0.3, 'weight_employment' => 0.2,
                'dependent_low_limit' => 2, 'dependent_mid_limit' => 5, 'dependent_high_limit' => 6
            ];
        }

        // prepare income boundaries
        $inc_l_max = floatval($config['income_low_max']);
        $inc_h_min = floatval($config['income_high_min']);
        $inc_mid_peak = ($inc_l_max + $inc_h_min) / 2; 
        $inc_m_max = floatval($config['income_mid_max']);

        // fuzzification
        // income
        $mu_inc_low  = $this->membershipLow($income, 0, $inc_l_max);
        $mu_inc_mid  = $this->membershipTriangular($income, $inc_l_max, $inc_mid_peak, $inc_h_min); 
        $mu_inc_high = $this->membershipHigh($income, $inc_h_min, $inc_m_max * 1.5); 

        // dependents
        $dep_l_lim = intval($config['dependent_low_limit']); 
        $dep_m_lim = intval($config['dependent_mid_limit']); 
        $dep_h_lim = intval($config['dependent_high_limit']); 

        $mu_dep_low  = ($dependents <= $dep_l_lim) ? 1.0 : 0.0;
        $mu_dep_mid  = ($dependents > $dep_l_lim && $dependents <= $dep_m_lim) ? 1.0 : 0.0;
        $mu_dep_high = ($dependents >= $dep_h_lim) ? 1.0 : 0.0;

        // employment
        $mu_emp_low = 0;
        $mu_emp_mid = 0;
        $mu_emp_high = 0;

        $emp_clean = strtolower(trim($emp_string));
        
        // definition of fuzzy categories for employment status
        $unemployed_keywords = ['tidak bekerja', 'penganggur', 'unemployed', 'suri rumah', 'student', 'pelajar', 'tiada'];
        $self_employed_keywords = ['bekerja sendiri', 'self-employed', 'peniaga', 'petani', 'nelayan', 'freelance', 'kontrak', 'pesara', 'pencen'];

        if (in_array($emp_clean, $unemployed_keywords)) {
            $mu_emp_low = 1.0; 
        } elseif (in_array($emp_clean, $self_employed_keywords)) {
            $mu_emp_mid = 1.0;
        } else {
            $mu_emp_high = 1.0;
        }

        // rule inference
        $recommendation = $this->evaluateRules($financialaid_id, 
            ['low' => $mu_inc_low, 'medium' => $mu_inc_mid, 'high' => $mu_inc_high],
            ['low' => $mu_dep_low, 'medium' => $mu_dep_mid, 'high' => $mu_dep_high],
            ['low' => $mu_emp_low, 'medium' => $mu_emp_mid, 'high' => $mu_emp_high]
        );

        // ahp scoring
        $w_inc = floatval($config['weight_income']);
        $w_dep = floatval($config['weight_dependent']);
        $w_emp = floatval($config['weight_employment']);
        
        // normalize weights
        $total_weight = $w_inc + $w_dep + $w_emp;
        if ($total_weight > 0) {
            $w_inc /= $total_weight;
            $w_dep /= $total_weight;
            $w_emp /= $total_weight;
        }

        // calculate weighted scores
        $score_inc = ($mu_inc_low * 1.0) + ($mu_inc_mid * 0.5) + ($mu_inc_high * 0.0);
        $score_dep = ($mu_dep_high * 1.0) + ($mu_dep_mid * 0.5) + ($mu_dep_low * 0.0);
        $score_emp = ($mu_emp_low * 1.0) + ($mu_emp_mid * 0.5) + ($mu_emp_high * 0.0);

        $final_score = ($score_inc * $w_inc) + ($score_dep * $w_dep) + ($score_emp * $w_emp);
        $final_percent = round($final_score * 100, 2);

        // final recommendation adjustment
        if ($recommendation === false || $recommendation === "Belum Diproses") {
            if ($final_percent >= 50) {
                $recommendation = "Layak";
            } else {
                $recommendation = "Tidak Layak";
            }
        }

        // return results
        return [
            'status' => 'Success',
            'score'  => $final_percent,
            'recommendation' => $recommendation,
            'details' => [
                'inc_membership' => ['L'=>$mu_inc_low, 'M'=>$mu_inc_mid, 'H'=>$mu_inc_high],
                'dep_membership' => ['L'=>$mu_dep_low, 'M'=>$mu_dep_mid, 'H'=>$mu_dep_high],
                'emp_membership' => ['L'=>$mu_emp_low, 'M'=>$mu_emp_mid, 'H'=>$mu_emp_high]
            ],
            'graph_data' => [
                'low_max'   => $inc_l_max,
                'mid_min'   => $inc_l_max + 1,
                'mid_peak'  => $inc_mid_peak,
                'mid_max'   => $inc_h_min - 1,
                'high_min'  => $inc_h_min
            ]
        ];
    }

    private function getConfig($id) {
        $query = "SELECT * FROM fuzzy_config WHERE financialaid_ID = ? LIMIT 1";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($res);
    }

    private function evaluateRules($id, $inc_mus, $dep_mus, $emp_mus) {
        
        // take rules from DB
        $query = "SELECT * FROM fuzzy_rules WHERE financialaid_ID = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $rules = [];
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $rules[] = [
                    'inc' => strtolower(trim($row['income_level'])),
                    'dep' => strtolower(trim($row['dependent_level'])),
                    'emp' => strtolower(trim($row['employment_level'])),
                    'out' => strtolower(trim($row['fuzzyrules_result']))
                ];
            }
        } else {
            $rules = $this->getDefaultRules(); 
        }

        $max_strength_layak = 0;
        $max_strength_gagal = 0;
        $rules_found = false;

        $map = [
            'rendah'=>'low', 'low'=>'low', 
            'sederhana'=>'medium', 'medium'=>'medium', 'mid'=>'medium',
            'tinggi'=>'high', 'high'=>'high'
        ];

        foreach ($rules as $r) {
            $rules_found = true;
            
            $k_i = $map[$r['inc']] ?? 'low';
            $k_d = $map[$r['dep']] ?? 'low';
            $k_e = $map[$r['emp']] ?? 'low';

            $mu_i = $inc_mus[$k_i] ?? 0;
            $mu_d = $dep_mus[$k_d] ?? 0;
            $mu_e = $emp_mus[$k_e] ?? 0;

            // fuzzy inference using MIN operator
            $rule_strength = min($mu_i, $mu_d, $mu_e);

            if (in_array($r['out'], ['layak', 'high', 'qualified', 'eligible', 'lulus'])) {
                if ($rule_strength > $max_strength_layak) $max_strength_layak = $rule_strength;
            } else {
                if ($rule_strength > $max_strength_gagal) $max_strength_gagal = $rule_strength;
            }
        }

        if (!$rules_found) return false;

        // defuzzification using MAX-MIN method
        if ($max_strength_layak >= $max_strength_gagal && $max_strength_layak > 0) {
            return "Layak";
        } elseif ($max_strength_gagal > $max_strength_layak) {
            return "Tidak Layak";
        }
        
        return false;
    }

    // standard logic fuzzy rules
    private function getDefaultRules() {
        return [
            // LOW INCOME RULES
            ['inc'=>'low', 'dep'=>'high', 'emp'=>'low', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'high', 'emp'=>'medium', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'high', 'emp'=>'high', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'medium', 'emp'=>'low', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'medium', 'emp'=>'medium', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'medium', 'emp'=>'high', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'low', 'emp'=>'low', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'low', 'emp'=>'medium', 'out'=>'layak'],
            ['inc'=>'low', 'dep'=>'low', 'emp'=>'high', 'out'=>'pertimbangan'],

            // MEDIUM INCOME RULES
            ['inc'=>'medium', 'dep'=>'high', 'emp'=>'low', 'out'=>'layak'],
            ['inc'=>'medium', 'dep'=>'high', 'emp'=>'medium', 'out'=>'layak'],
            ['inc'=>'medium', 'dep'=>'high', 'emp'=>'high', 'out'=>'pertimbangan'],
            ['inc'=>'medium', 'dep'=>'medium', 'emp'=>'low', 'out'=>'layak'],
            ['inc'=>'medium', 'dep'=>'medium', 'emp'=>'medium', 'out'=>'pertimbangan'],
            ['inc'=>'medium', 'dep'=>'medium', 'emp'=>'high', 'out'=>'tidak layak'],
            ['inc'=>'medium', 'dep'=>'low', 'emp'=>'low', 'out'=>'pertimbangan'],
            ['inc'=>'medium', 'dep'=>'low', 'emp'=>'medium', 'out'=>'tidak layak'],
            ['inc'=>'medium', 'dep'=>'low', 'emp'=>'high', 'out'=>'tidak layak'],

            // HIGH INCOME RULES
            ['inc'=>'high', 'dep'=>'high', 'emp'=>'low', 'out'=>'pertimbangan'],
            ['inc'=>'high', 'dep'=>'high', 'emp'=>'medium', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'high', 'emp'=>'high', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'medium', 'emp'=>'low', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'medium', 'emp'=>'medium', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'medium', 'emp'=>'high', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'low', 'emp'=>'low', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'low', 'emp'=>'medium', 'out'=>'tidak layak'],
            ['inc'=>'high', 'dep'=>'low', 'emp'=>'high', 'out'=>'tidak layak']
        ];
    }

    // membership functions
    private function membershipTriangular($x, $a, $b, $c) {
        if ($x <= $a || $x >= $c) return 0.0;
        if ($x == $b) return 1.0;
        if ($x < $b) return ($x - $a) / ($b - $a);
        return ($c - $x) / ($c - $b);
    }

    private function membershipLow($x, $min, $max) {
        if ($x >= $max) return 0.0;
        if ($x <= $min) return 1.0; 
        return ($max - $x) / ($max - $min);
    }

    private function membershipHigh($x, $min, $max) {
        if ($x <= $min) return 0.0;
        if ($x >= $max) return 1.0;
        return ($x - $min) / ($max - $min);
    }
}
?>