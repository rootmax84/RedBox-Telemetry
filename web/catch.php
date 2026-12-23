<?php
$c = $_GET['c'] ?? '';

if ($c !== '') {
    $http_code = match($c) {
        'loginfailed', 'csrffailed' => 401,
        'disabled' => 403,
        'dberror' => 503,
        'maintenance' => 423,
        'noshare', '404' => 404,
        'block', 'toomanyattempts' => 429,
        'error' => 500,
        default => 204,
    };
    http_response_code($http_code);
} else {
    http_response_code(204);
}

// Error pages always use the light palette, regardless of the viewer's session.
$head_force_light_theme = true;
include_once __DIR__ . '/src/head.php';
?>
<body style="display:flex; justify-content:center; align-items:center; height:100vh">
    <div class="login login-form" id="login-form" style="width:fit-content; text-align:center">
    <?php
        if ($c == "disabled") { ?>
            <script>setTimeout(()=>{location.href='/logout'}, 5000);</script>
            <h4 l10n='catch.disabled'><?= l10n_text('catch.disabled') ?></h4>
        <?php
        }
        elseif ($c == "loginfailed") { ?>
            <script>setTimeout(()=>{location.href='/'}, 2000);</script>
            <h4 l10n='catch.loginfailed'><?= l10n_text('catch.loginfailed') ?></h4>
        <?php
        }
        elseif ($c == "csrffailed") { ?>
            <script>setTimeout(()=>{location.href='/'}, 2000);</script>
            <h4 l10n='catch.csrf'><?= l10n_text('catch.csrf') ?></h4>
        <?php
        }
        elseif ($c == "toomanyattempts") { ?>
            <script>setTimeout(()=>{location.href='/'}, 5000);</script>
            <h4 style="line-height:1.5" l10n='catch.banned'></h4>
        <?php
        }
        elseif ($c == "dberror") { ?>
            <script>setTimeout(()=>{location.href='/'}, 10000);</script>
            <h4 l10n='catch.dberror'><?= l10n_text('catch.dberror') ?></h4>
        <?php
        }
        elseif ($c == "maintenance") { ?>
            <h4 style="line-height:1.5" l10n='catch.maintenance'></h4>
        <?php
        }
        elseif ($c == "noshare") { ?>
            <script>setTimeout(()=>{location.href='/'}, 5000);</script>
            <h4 l10n='catch.noshare'><?= l10n_text('catch.noshare') ?></h4>
        <?php
        }
        elseif ($c == "block") { ?>
            <script>setTimeout(()=>{location.href='/'}, 10000);</script>
            <h4 style="line-height:1.5" l10n='catch.block'></h4>
        <?php
        }
        elseif ($c == "error") { ?>
            <script>setTimeout(()=>{location.href='/'}, 2000);</script>
            <h4 style="line-height:1.5" l10n='catch.error'><?= l10n_text('catch.error') ?></h4>
        <?php
        }
        elseif ($c == "404") { ?>
            <script>setTimeout(()=>{location.href='/'}, 2000);</script>
            <h4 style="line-height:1.5">404</h4>
        <?php
        }
    ?>
    </div>
    <div class="login-background"></div>
 </body>
</html>