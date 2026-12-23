<?php
declare(strict_types=1);
require __DIR__.'/../app/Engineering.php';require __DIR__.'/../app/Advanced.php';require __DIR__.'/../app/Models.php';
use OilPixels\E;use OilPixels\Advanced;
$ok=0;$failed=0;
function test(string $name,callable $fn):void{global $ok,$failed;try{$fn();echo "PASS $name\n";$ok++;}catch(Throwable $e){echo "FAIL $name: {$e->getMessage()}\n";$failed++;}}
function near(float $actual,float $expected,float $tol=1e-7):void{if(!is_finite($actual)||abs($actual-$expected)>$tol)throw new RuntimeException("Expected $expected, got $actual; tolerance $tol");}
function defaults(array $defs):array{$a=[];foreach($defs as $k=>$d)$a[$k]=is_array($d[1])?array_key_first($d[1]):$d[1];return $a;}
function expectError(callable $fn):void{try{$fn();}catch(DomainException){return;}throw new RuntimeException('Expected input rejection');}
test('Notebook composite Vogel AOFP',fn()=>near(E::ipr(0,3000,1500,1.5),3500));
test('Bubble-point continuity',fn()=>near(E::ipr(1500,3000,1500,1.5),2250));
test('IPR inverse across pressure range',function(){for($p=0;$p<=3000;$p+=100)near(E::iprPressure(E::ipr($p,3000,1500,1.5),3000,1500,1.5),$p,1e-6);});
test('Saturated reservoir IPR',fn()=>near(E::ipr(0,1000,1500,1.8),1000));
test('Zero and laminar friction',function(){near(E::friction(0,0),0);near(E::friction(1000,0),0.064);});
test('Static vertical hydrostatic solution',function(){$a=defaults(wellDefs());$r=E::single($a,0);near($r['pwf_psia'],400+850*9.80665*7000*0.3048/6894.757293168);near($r['friction_psi'],0);});
test('Horizontal pipe gravity is zero',function(){$a=defaults(wellDefs());$a['angle_deg']=0;near(E::single($a,1000)['gravity_psi'],0);});
test('Laminar Darcy pressure loss matches Hagen–Poiseuille',function(){$a=defaults(wellDefs());$a['angle_deg']=0;$a['mu_cp']=100;$q=100;$r=E::single($a,$q);$d=$a['diameter_in']*0.0254;$l=$a['length_ft']*0.3048;$Q=$q*$a['bo']*E::BBL/86400;near($r['friction_psi'],128*0.1*$l*$Q/(M_PI*$d**4)/E::PSI);});
test('Nodal operating residual',function(){$a=defaults(wellDefs()+fluidDefs());$r=E::nodal($a,$a);if(count($r['operating_points'])!==1)throw new RuntimeException('Expected one root');near($r['operating_points'][0]['residual_psi'],0,1e-5);});
test('Nodal no natural flow',function(){$a=defaults(wellDefs()+fluidDefs());$a['pwh']=3500;$r=E::nodal($a,$a);near(count($r['operating_points']),0);});
test('PVT saturation continuity and Rs cap',function(){$a=defaults(fluidDefs());$pb=E::pvt($a,1000)['pb_psia'];near(E::pvt($a,$pb)['rs_scf_stb'],$a['rsb']);near(E::pvt($a,$pb-0.00001)['bo_rb_stb'],E::pvt($a,$pb+0.00001)['bo_rb_stb'],1e-7);near(E::pvt($a,$pb+1000)['rs_scf_stb'],$a['rsb']);});
test('Beggs–Brill horizontal single-liquid limit',function(){$r=E::bbGradient(0.001,0,850,20,0.005,0.00002,0.03,0.06,0,0,1e6);near($r['holdup'],1);if($r['gradient_pa_m']<=0)throw new RuntimeException('Nonpositive friction');});
test('Beggs–Brill pressure traverse step refinement (synthetic)',function(){$a=defaults(wellDefs()+fluidDefs());$a['steps']=160;$p=E::traverse($a,$a,500)['pwf_psia'];$a['steps']=320;$p2=E::traverse($a,$a,500)['pwf_psia'];near($p,$p2,10);});
test('Exponential decline analytic cumulative',function(){$r=E::decline(['qi'=>1000,'di'=>0.2,'b'=>0,'years'=>10])['final'];near($r['q_stb_d'],1000*exp(-2));near($r['np_stb'],365.25*1000*(1-exp(-2))/0.2,1e-6);});
test('Harmonic and constant decline',function(){near(E::decline(['qi'=>1000,'di'=>0.2,'b'=>1,'years'=>10])['final']['np_stb'],365.25*1000*log(3)/0.2,1e-6);near(E::decline(['qi'=>1000,'di'=>0,'b'=>1.2,'years'=>10])['final']['np_stb'],3652500,1e-6);});
test('Material balance simple synthetic case',function(){near(E::mbe(['np'=>100,'rp'=>0,'bo'=>1.2,'boi'=>1.1,'rs'=>0,'rsi'=>0,'bg'=>0.001])['ooip_stb'],1200,1e-7);});
test('Archie known saturation',fn()=>near(E::archie(['phi'=>0.2,'rw'=>0.05,'rt'=>20,'a'=>1,'m'=>2,'n'=>2])['sw_raw'],0.25));
test('PR cubic roots',function(){$r=Advanced::cubic(-6,11,-6);near($r[0],1);near($r[1],2);near($r[2],3);});
test('PR synthetic flash fugacity and mass residual',function(){$a=defaults(modelDefs()['flash'][1]);$r=Advanced::flash($a);if(!$r['converged_iteration']||$r['vapor_fraction']<=0||$r['vapor_fraction']>=1)throw new RuntimeException('Expected converged two-phase candidate');near($r['component_balance_residual'],0,1e-7);near($r['log_k_residual'],0,1e-7);});
test('Minimum curvature vertical segment',function(){$r=Advanced::trajectory(['delta_md_ft'=>300,'inc1'=>0,'inc2'=>0,'azi1'=>0,'azi2'=>0]);near($r['delta_tvd_ft'],300);near($r['delta_north_ft'],0);});
test('Reject invalid root, pressure, and saturation',function(){expectError(fn()=>E::root(fn($x)=>$x*$x+1,-1,1));expectError(fn()=>E::ipr(3001,3000,1500,1.5));expectError(fn()=>E::archie(['phi'=>0,'rw'=>1,'rt'=>1,'a'=>1,'m'=>2,'n'=>2]));});
foreach(modelDefs() as $k=>$m)test("Default model: $k",function()use($m){json_encode($m[2](defaults($m[1])),JSON_THROW_ON_ERROR);});
echo "\n$ok passed, $failed failed\n";exit($failed?1:0);
