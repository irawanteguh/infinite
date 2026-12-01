<?php
// Read access policy fixtures only; no live connections.
define('FCPATH',dirname(__DIR__,2).'/public/'); chdir(FCPATH);
require FCPATH.'../app/Config/Paths.php'; $paths=new Config\Paths();
require rtrim($paths->systemDirectory,'/').'/bootstrap.php';
if(!defined('ENVIRONMENT')) define('ENVIRONMENT','testing');
Config\Services::codeigniter()->initialize();
$db=Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true],false);
$db->query('CREATE TABLE dt01_qi_indikator_ms (indikator_id TEXT,group_id TEXT,org_id TEXT,active TEXT)');
$db->table('dt01_qi_indikator_ms')->insert(['indikator_id'=>'indicator','group_id'=>'g','org_id'=>'o','active'=>'1']);
$db->query('CREATE TABLE dt01_gen_department_ms (department_id TEXT,department TEXT,group_id TEXT,org_id TEXT,user_id TEXT,active TEXT)');
$db->query('CREATE TABLE dt01_gen_user_data (user_id TEXT,group_id TEXT,org_id TEXT,department_id TEXT,active TEXT)');
$db->query('CREATE TABLE dt01_qi_indikator_hd (transaksi_id TEXT,indikator_id TEXT,group_id TEXT,org_id TEXT,department_id TEXT,pic TEXT,active TEXT)');
$db->table('dt01_gen_department_ms')->insert(['department_id'=>'unit','group_id'=>'g','org_id'=>'o','user_id'=>'manager','active'=>'1']);
$db->table('dt01_gen_user_data')->insertBatch([
['user_id'=>'pic','group_id'=>'g','org_id'=>'o','department_id'=>'unit','active'=>'1'],
['user_id'=>'colleague','group_id'=>'g','org_id'=>'o','department_id'=>'unit','active'=>'1'],
['user_id'=>'foreign','group_id'=>'g','org_id'=>'other','department_id'=>'unit','active'=>'1'],
]);
$db->table('dt01_qi_indikator_hd')->insert(['transaksi_id'=>'ref','indikator_id'=>'indicator','group_id'=>'g','org_id'=>'o','department_id'=>'unit','pic'=>'pic','active'=>'1']);
$model=new Modules\Qi\Models\IndikatorunitModel($db);
$count=0;
function check($ok,$label){global $count;if(!$ok)throw new RuntimeException($label);$count++;}
check($model->indicatorReadable('ref','g','o','manager'),'manager retains access');
check($model->indicatorReadable('ref','g','o','pic'),'same department assigned PIC allowed');
check(count($model->datamasterdepartment('g','o','pic'))===1,'assigned PIC gets department option for indicator edits');
check(count($model->datamasterdepartment('g','o','colleague'))===0,'unassigned colleague does not get management department option');
check(!$model->indicatorReadable('ref','g','o','colleague'),'same department non PIC denied');
check(!$model->indicatorReadable('ref','g','other','foreign'),'other organization denied');
check(!$model->indicatorReadable('ref','other','o','pic'),'other group denied');
check($model->indikatorBelongsTo('ref','indicator','g','o','pic'),'same-department assigned PIC can submit assessments');
check($model->indikatorReferenceBelongsTo('ref','g','o','pic'),'assigned PIC can manage own indicator');
check(!$model->indikatorBelongsTo('ref','wrong','g','o','pic'),'wrong indicator rejected');
check(!$model->indikatorBelongsTo('ref','indicator','g','o','colleague'),'nonassigned colleague cannot submit');
check($model->canUpdateIndicatorDepartment('ref','unit','g','o','pic'),'PIC can edit within own indicator department');
check(!$model->canUpdateIndicatorDepartment('ref','elsewhere','g','o','pic'),'PIC cannot move indicator to another department');
$db->table('dt01_gen_user_data')->where('user_id','pic')->update(['department_id'=>'elsewhere']);
check(!$model->indicatorReadable('ref','g','o','pic'),'assigned PIC in other department denied');
check(!$model->indikatorBelongsTo('ref','indicator','g','o','pic'),'PIC in another department cannot submit');
$db->table('dt01_gen_user_data')->where('user_id','pic')->update(['department_id'=>'unit','active'=>'0']);
check(!$model->indicatorReadable('ref','g','o','pic'),'inactive PIC denied');
$db->table('dt01_gen_user_data')->where('user_id','pic')->update(['active'=>'1']);
$db->table('dt01_qi_indikator_hd')->update(['active'=>'0']);
check(!$model->indicatorReadable('ref','g','o','pic'),'inactive indicator denied');
$db->table('dt01_qi_indikator_hd')->update(['active'=>'1']);
$db->table('dt01_gen_department_ms')->update(['active'=>'0']);
check(!$model->indicatorReadable('ref','g','o','pic'),'inactive department denied');
$db->table('dt01_gen_department_ms')->update(['active'=>'1']);
$db->table('dt01_qi_indikator_ms')->update(['active'=>'0']);
check(!$model->indicatorReadable('ref','g','o','pic'),'inactive master denies direct detail access');
check(!$model->indikatorBelongsTo('ref','indicator','g','o','pic'),'inactive master denies assessment submission');
check(count($model->datamasterdepartment('g','o','pic'))===0,'inactive master excluded from assignment department options');
$db->table('dt01_qi_indikator_ms')->update(['active'=>'1']);
$db->query('CREATE TABLE dt01_gen_department_member (group_id TEXT,org_id TEXT,department_id TEXT,user_id TEXT)');
$db->resetDataCache();
$db->table('dt01_gen_department_member')->insert(['group_id'=>'g','org_id'=>'o','department_id'=>'unit','user_id'=>'colleague']);
check(count($model->datamasterdepartment('g','o','colleague'))===1,'additional member receives department filter option');
check($model->indicatorReadable('ref','g','o','colleague',true),'additional member can read unit indicator');
check($model->indikatorBelongsTo('ref','indicator','g','o','colleague'),'active additional member can submit assessments');
check(!$model->canUpdateIndicatorDepartment('ref','unit','g','o','colleague'),'membership does not grant indicator editing');
check(!$model->indicatorReadable('ref','g','other','colleague',true),'membership cannot cross organization');
$db->table('dt01_gen_user_data')->where('user_id','colleague')->update(['active'=>'0']);
check(count($model->datamasterdepartment('g','o','colleague'))===0,'inactive member excluded from toolbar');
check(!$model->indicatorReadable('ref','g','o','colleague',true),'inactive member denied read access');
check(!$model->indikatorBelongsTo('ref','indicator','g','o','colleague'),'inactive member denied assessment writes');
echo "QI access: $count checks passed (isolated SQLite).\n";
