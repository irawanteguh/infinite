<?php
namespace Modules\Developer\Controllers;

use App\Controllers\BaseController;
use Modules\Developer\Libraries\QiSync;

class Syncqi extends BaseController
{
    public function index()
    {
        return view('template/dashboard-light-aside', ['contents'=>view('Modules\Developer\Views\v_syncqi')]);
    }

    private function sync(): QiSync
    {
        return new QiSync((string)session()->get('groupid'),(string)session()->get('orgid'),(string)session()->get('userid'));
    }

    public function options()
    {
        return $this->run(function () { return $this->sync()->options(); });
    }

    public function users()
    {
        return $this->run(function () {
            $department=request()->getPost('department');
            if(!is_string($department) || strlen($department)>36) throw new \DomainException('Unit tujuan tidak valid.');
            return $this->sync()->users($department);
        });
    }

    public function updatefrequency()
    {
        return $this->run(function () {
            $values=[];
            foreach(['indicator','frequency','expected'] as $key) {
                $value=request()->getPost($key);
                if(!is_string($value) || strlen($value)>36) throw new \DomainException('Pilihan frekuensi tidak valid.');
                $values[$key]=$value;
            }
            $result=$this->sync()->updateFrequency($values['indicator'],$values['frequency'],$values['expected']);
            session()->remove('syncqi_plan');
            return $result;
        });
    }

    public function candidates()
    {
        return $this->run(function () {
            session()->remove('syncqi_plan');
            return $this->sync()->candidates($this->input());
        });
    }

    public function preview()
    {
        return $this->run(function () {
            session()->remove('syncqi_plan');
            $mapping=request()->getPost('mapping');
            if(!is_string($mapping) || strlen($mapping)>500000) throw new \DomainException('Pemetaan tidak valid.');
            $mapping=json_decode($mapping,true);
            if(!is_array($mapping)) throw new \DomainException('Pemetaan tidak valid.');
            $plan=$this->sync()->preview($this->input(),$mapping,request()->getPost('replace')==='1',request()->getPost('reactivate')==='1');
            if(strlen(serialize($plan))>8000000) throw new \DomainException('Preview terlalu besar. Kurangi jumlah indikator yang dipilih.');
            $plan['token']=bin2hex(random_bytes(24));
            $plan['owner']=[session()->get('groupid'),session()->get('orgid'),session()->get('userid')];
            $plan['completed']=[];
            session()->set('syncqi_plan',$plan);
            $result=$plan;
            unset($result['owner'],$result['completed']);
            foreach($result['items'] as &$item) foreach($item['operations'] as &$op) {
                unset($op['before']); // Preview exposes only the fields involved in this change.
            }
            unset($item,$op);
            return $result;
        });
    }

    public function execute()
    {
        return $this->run(function () {
            $plan=session()->get('syncqi_plan');
            $token=request()->getPost('token'); $index=request()->getPost('index');
            if(!is_array($plan) || !is_string($token) || !hash_equals($plan['token'],$token)
                || $plan['expires']<time() || $plan['owner']!==[session()->get('groupid'),session()->get('orgid'),session()->get('userid')]) throw new \DomainException('Preview berakhir. Buat preview baru.');
            if(!is_string($index) || !ctype_digit($index) || !isset($plan['items'][(int)$index])) throw new \DomainException('Batch tidak valid.');
            $index=(int)$index;
            // A preview with conflicts cannot be partially executed.
            foreach($plan['items'] as $item) foreach($item['operations'] as $op) if($op['action']==='conflict') throw new \DomainException('Selesaikan konflik pada preview sebelum eksekusi.');
            if(!in_array($index,$plan['completed'],true)) {
                if($index!==count($plan['completed'])) throw new \DomainException('Urutan batch tidak valid.');
                $this->sync()->execute($plan['items'][$index],$plan['context']);
                $plan['completed'][]=$index;
                session()->set('syncqi_plan',$plan);
            }
            return ['completed'=>count($plan['completed']),'total'=>count($plan['items']),'name'=>$plan['items'][$index]['name']];
        });
    }

    private function input(): array
    {
        return array_intersect_key((array)request()->getPost(),array_flip(['source_unit','department','period','pic']));
    }

    private function run(callable $callback)
    {
        try {
            if(!session()->get('loggedin')) return $this->json(null,'Sesi berakhir.',401);
            if(strtoupper(request()->getMethod())!=='POST') return $this->json(null,'Gunakan POST.',405);
            service('security')->verify(request());
            return $this->json($callback());
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $e) {
            return $this->json(null,'Token keamanan berakhir. Muat ulang halaman.',403);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->json(null,$e->getMessage(),422);
        } catch (\Throwable $e) {
            // Never expose driver errors, source payloads, credentials, or stack traces.
            log_message('error','QI sync failed ({class}, code {code}).',['class'=>get_class($e),'code'=>$e->getCode()]);
            return $this->json(null,'Sinkronisasi gagal. Periksa koneksi dan skema kedua database; batch yang gagal dibatalkan.',500);
        }
    }

    private function json($result,string $message='',int $status=200)
    {
        return response()->setStatusCode($status)->setHeader('Cache-Control','private, no-store')->setJSON([
            'responseCode'=>$status===200?'00':'01','responseDesc'=>$message,'responseResult'=>$result,
            'csrfName'=>csrf_token(),'csrfHash'=>csrf_hash(),
        ]);
    }
}
