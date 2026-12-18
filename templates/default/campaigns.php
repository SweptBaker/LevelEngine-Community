<?php
declare(strict_types=1);
if(!isset($config))exit;
require_once dirname(__DIR__,2).'/lib/hub-campaigns.php';
$display=lg_cause_section();
if(!$display['visible'])return;
$actionsList=lg_campaign_public();
if(!$actionsList)return;
$first=$display['count']?:count($actionsList);
?>
<aside id="nasze-akcje" class="lg-causes" aria-label="<?=e($display['title'])?>">
<?php foreach($actionsList as $i=>$cause):
if($i===$first):?><details><summary><?=e($display['more'])?> (<?=count($actionsList)-$first?>)</summary><?php endif;
lg_cause_card($cause,$display);
endforeach;if(count($actionsList)>$first):?></details><?php endif;?>
</aside>
