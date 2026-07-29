<?php

?>

            </div>
        </div>

        <div id="footer">
            <div class="jumbotron push-spaces">
                <strong>
                    <?= lang('Common.copyrights', [date('Y')]) ?> ·
                    <?= esc(config(\Config\Branding::class)->appName) ?> ·
                    <?= esc(config('App')->application_version) ?>
                </strong>.
            </div>
        </div>
    </body>
</html>
