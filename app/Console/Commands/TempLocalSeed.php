<?php
namespace App\Console\Commands;
use App\Models\{House,Oil,OilOffer,Review,User};
use App\Services\AggregateService;
use Illuminate\Console\Command;
class TempLocalSeed extends Command
{
    protected $signature = 'temp:seed-offers';
    public function handle(): int
    {
        $oil = Oil::where('slug','hamed-437')->first();
        $houses = House::orderBy('id')->take(3)->get();
        $ids = OilOffer::where('oil_id',$oil->id)->pluck('id');
        Review::where('reviewable_type','offer')->whereIn('reviewable_id',$ids)->delete();
        OilOffer::where('oil_id',$oil->id)->delete();
        $users = collect(range(1,3))->map(fn ($i) => User::firstOrCreate(
            ['email' => 'localtest'.$i.'@example.test'],
            ['name' => 'مستخدم تجربة '.$i, 'username' => 'localtest'.$i, 'password' => bcrypt('Passw0rd!2345'), 'is_seeded' => false]
        ));
        foreach ($houses as $i => $h) {
            $offer = OilOffer::create(['oil_id'=>$oil->id,'house_id'=>$h->id,'label'=>'تركيبة '.$h->name,'size_ml'=>12,'currency'=>'EGP','is_active'=>true]);
            foreach ([[5,5],[4,4],[3]][$i] as $k => $r) {
                $u = $users[$k];
                Review::create(['user_id'=>$u->id,'reviewable_type'=>(new OilOffer)->getMorphClass(),'reviewable_id'=>$offer->id,'rating'=>$r,'body'=>'تجربة محلية','status'=>'published','is_seeded'=>false]);
            }
            app(AggregateService::class)->refreshOffer($offer);
        }
        app(AggregateService::class)->refreshOil($oil);
        $data = \App\Support\CloneHouses::for($oil->fresh('offers.house'));
        $this->info('offers '.$oil->offers()->count().' ranked '.var_export($data['ranked'],true).' total '.$data['total_ratings']);
        foreach ($data['rated'] as $r) { $this->line($r['house']->name.' '.$r['rating'].' ('.$r['ratings'].')'); }
        return self::SUCCESS;
    }
}
