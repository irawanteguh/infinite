(() => {
    'use strict';
    const root = document.getElementById('claim-studio');
    if (!root) return;
    const C = window.ClaimCharts, {escape:esc, format:fmt} = C;
    const el = key => root.querySelector('#ci-'+key);
    const catalog = JSON.parse(root.dataset.catalog);
    const tabs = [...root.querySelectorAll('[data-tab]')];
    const output = el('output'), message = el('message');
    const form = el('filters'), controls = el('controls');
    const fields = ['source','dimension','split','metric','aggregation','sort','chart'];
    const chosen = () => Object.fromEntries(fields.map(k=>[k,el(k).value]));
    const button = (attr, label, icon) => `<button type="button" class="btn btn-sm btn-light-primary" ${attr}><i class="bi bi-${icon}"></i>${label}</button>`;
    const heading = (title,copy,actions='') => `<header><div><h2>${esc(title)}</h2><p>${esc(copy)}</p></div>${actions}</header>`;
    const panel = (title,copy,body,cls='') => `<section class="ci-panel ${cls}">${heading(title,copy)}${body}</section>`;
    const periods = () => ({year:el('year').value,month:el('month').value,service:el('service').value});
    const favoriteKey = 'infinite.claim.explorer.config.v1';
    const drill = [];
    let tab, status='', offset=0, timer, controller, table, doctors=[], requestId=0;
    const preset = {
        use:['episode','service','severity','count','matrix'],
        finance:['episode','service','','gap','bars'],
        clinical:['episode','diagnosis','procedure','count','matrix'],
        doctor:['episode','physician','','count','physician'],
        claim:['claim','algorithm','status','count','matrix']
    };
    function select(k, options, wanted) {
        const field = el(k);
        field.replaceChildren(...Object.entries(options).map(([v,name])=>new Option(name,v)));
        if (Object.hasOwn(options,wanted)) field.value=wanted;
        if (window.jQuery && jQuery(field).hasClass('select2-hidden-accessible')) {
            jQuery(field).select2('destroy').select2({width:'100%',minimumResultsForSearch:0});
        }
    }
    function configure(values={}) {
        const active = preset[tab];
        const sources = active ? [active[0]] : Object.keys(catalog);
        select('source',Object.fromEntries(sources.map(s=>[s,catalog[s].name])),values.source);
        const source = catalog[el('source').value];
        const dims = source.dimensions;
        select('dimension',dims,values.dimension ?? active?.[1] ?? 'service');
        const split = Object.fromEntries(Object.entries(dims).filter(([id])=>id!==el('dimension').value));
        select('split',{'':'Tanpa pemisah',...split},values.split ?? active?.[2] ?? '');
        select('metric',Object.fromEntries(Object.entries(source.metrics).map(([k,v])=>[k,v[0]])),values.metric ?? active?.[3] ?? 'count');
        const agg = {count:'Jumlah',distinct:'Unik',sum:'Total',avg:'Rata-rata terisi',ratio:'Proporsi'};
        select('aggregation',Object.fromEntries(source.metrics[el('metric').value][1].map(k=>[k,agg[k]])),values.aggregation);
        select('sort',{high:'Terbesar',low:'Terkecil',label:'Nama kelompok'},values.sort ?? (tab==='doctor'?'label':'high'));
        const options = {bars:el('dimension').value==='month' && !el('split').value ? 'Tren bulanan' : 'Batang',...(el('split').value ? {matrix:'Matriks',terrain:'Ruang 3D'} : {}),table:'Tabel'};
        if (el('metric').value==='count') {
            if (el('split').value) options.relationship='Jejaring';
            if (el('source').value==='episode' && el('dimension').value==='physician') options.physician='Volume × LOS';
        }
        const monthlyPair=el('split').value && [el('dimension').value,el('split').value].includes('month');
        select('chart',monthlyPair?{matrix:'Matriks bulanan',table:'Tabel'}:options,values.chart ?? active?.[4] ?? 'bars');
        fields.forEach(k=>el(k).parentElement.hidden=el(k).length===1);
        el('status').hidden=el('source').value!=='claim';
        el('save').hidden=tab!=='explore';
        el('restore').hidden=tab!=='explore'||!readFavorite();
        el('config').textContent=active ? tabs.find(t=>t.dataset.tab===tab).textContent.trim()+' · pilihan analisis' : 'Analytics Explorer';
        setStatus(status);
        drawChips();
    }
    function readFavorite() {
        try { return JSON.parse(sessionStorage.getItem(favoriteKey)); } catch { return null; }
    }
    function setStatus(value) {
        status=el('status').hidden?'':value;
        root.querySelectorAll('[data-status]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.status===status)));
    }
    function drawChips() {
        el('chips').innerHTML=drill.map(([dim,label],i)=>button(`data-remove="${i}"`,esc(catalog[el('source').value].dimensions[dim]+' · '+label),'x-circle')).join('');
    }
    function focus(filters) {
        return Object.fromEntries(filters.flatMap(([dim,label],i)=>[[i?'second':'filter',dim],[i?'other':'value',label]]));
    }
    async function query(params,signal) {
        const body=new URLSearchParams({...periods(),...params});
        const token=form.querySelector('[type=hidden]');
        if (token) body.set(token.name,token.value);
        const result=await fetch(root.dataset.endpoint,{method:'POST',body,signal,cache:'no-store',
            headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
        if (result.redirected) throw new Error('Sesi berakhir. Silakan masuk kembali.');
        const json=await result.json();
        if (!result.ok || json.responseCode!=='00') throw new Error(json.responseDesc || 'Akses tidak tersedia.');
        return json.responseResult;
    }
    const series = (data,key,name) => ({name,data:data.months.map(row=>row?.[key]??null)});
    const pickMonth = month => {el('month').value=String(month);offset=0;reload();};
    function kpi(data,metric,label,info,icon) {
        const value=data.total?.[metric], prior=data.previous?.[metric];
        const change=value!=null && prior!=null && +prior!==0 && metric!=='gap'
            ? `${+value>+prior?'+':''}${fmt(100*(value-prior)/Math.abs(prior))}%` : '';
        return `<article class="ci-stat">
            <div><i class="bi bi-${icon}"></i>${esc(label)}</div>
            <strong title="${fmt(value,metric)}">${fmt(value,metric,true)}</strong>
            <small>${esc(info)}</small>
            <div class="ci-compare"><span>${+el('year').value-1} · ${fmt(prior,metric,true)} ${change}</span>${C.spark(series(data,metric).data,metric)}</div>
        </article>`;
    }
    function episodeStats(data) {
        const t=data.total || {};
        return [
            kpi(data,'samples','Episode',fmt(t.inpatient)+' inap · '+fmt(t.outpatient)+' jalan','activity'),
            kpi(data,'hospital','Tarif RS',fmt(t.hospitalN)+' nominal terisi','hospital'),
            kpi(data,'ina','Total INA-CBG',fmt(t.inaN)+' nominal terisi','receipt'),
            kpi(data,'gap','Selisih tarif','Total INA-CBG dikurangi RS','arrow-left-right'),
        ].join('');
    }
    function claimStats(data) {
        const t=data.total || {};
        return [
            kpi(data,'samples','Baris BAHV',fmt(t.uniqueSep)+' SEP unik terisi','files'),
            kpi(data,'pending','Pending',fmt(t.pendingValued)+' nominal terisi','hourglass-split'),
            kpi(data,'amount','Pengajuan pending','Total nominal tercatat','wallet2'),
            kpi(data,'rejected','Tidak layak',fmt(t.dispute)+' dispute eksplisit','file-earmark-x'),
        ].join('');
    }
    const note = text => `<p class="ci-note"><i class="bi bi-info-circle"></i>${esc(text)}</p>`;
    const facts = entries => `<dl class="ci-facts">${entries.map(([k,v])=>`<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>`;
    const noData = 'Belum ada data untuk cakupan ini. Coba periode atau layanan lain.';
    const financialNote = 'Selisih tarif memakai total INA-CBG dikurangi total tarif RS. Nilai ini tidak menunjukkan laba, rugi, atau pembayaran aktual.';
    const claimNote = 'BAHV memuat baris pengajuan, termasuk verifikasi berulang. Tanda — pada dispute berarti tidak ditemukan status DISPUTE eksplisit. Tidak layak dihitung terpisah.';
    const joinNote = 'Kunci unik memakai SEP terisi, tanggal pulang, dan layanan sama. Proporsi pending = kunci dengan pending ÷ seluruh kunci episode unik, termasuk yang tanpa padanan. Nominal menjumlahkan baris pending terisi, termasuk pengulangan.';
    const doctorNote = 'Bandingkan volume dan kompleksitas kasus. Nama DPJP mengikuti teks sumber. Spesialisasi belum tersedia. Angka ini tidak menilai kualitas klinis.';
    function overview(episode,claim) {
        // Each source keeps its own grain and denominator.
        let html='', plots=[];
        if (episode?.total) {
            const t=episode.total;
            html+=`<div class="ci-stats">${episodeStats(episode)}</div>
                <div class="ci-bento">${panel('Tren pelayanan','Pilih titik untuk menyaring bulan pulang.','<div id="ci-visit"></div>')}
                ${panel('Profil pelayanan','Episode sesuai filter aktif.',facts([
                    ['Rerata LOS inap',fmt(t.los,'los')+' · n = '+fmt(t.losN)],
                    ['LOS inap < 2 hari',fmt(t.shortStay)],
                    ['SL I · LOS > 7 hari',fmt(t.longI)],['SL III · LOS < 4 hari',fmt(t.shortIII)],
                    ...('physicians' in t ? [['Nama DPJP terisi',fmt(t.physicians)]]:[]),
                    ['Tarif iDRG',fmt(t.idrg,'idrg')],['Selisih negatif',fmt(t.negative)]
                ]))}</div>${note(financialNote)}`;
            plots.push(()=>C.trend(el('visit'),[series(episode,'inpatient','Rawat inap'),series(episode,'outpatient','Rawat jalan')],'count',pickMonth));
        } else if (episode) html+=note('Episode e-Klaim · '+noData);
        if (claim?.total) {
            const t=claim.total;
            html+=`<div class="ci-stats">${claimStats(claim)}</div>
                <div class="ci-bento">${panel('Hasil verifikasi','Jumlah baris berdasarkan bulan pulang.','<div id="ci-verification"></div>')}
                ${panel('Cakupan BAHV','Snapshot terpilih.',facts([
                    ['Nilai pengajuan',fmt(t.submission,'submission')],['Nominal terisi',fmt(t.valued)+' / '+fmt(t.samples)],
                    ['Baris pending',fmt(t.pending)+' / '+fmt(t.samples)],['Dispute eksplisit',fmt(t.dispute)]
                ]))}</div>${note(claimNote)}`;
            plots.push(()=>C.trend(el('verification'),[series(claim,'pending','Pending'),series(claim,'rejected','Tidak layak'),series(claim,'dispute','Dispute')],'count',pickMonth));
        } else if (claim) html+=note('Snapshot BAHV · '+noData);
        output.innerHTML=html;
        plots.forEach(render=>render());
    }
    function compareProfiles(profiles) {
        if (!profiles.length) return '';
        return `<div class="ci-profiles">${profiles.map(({name,stats,link},i)=>{
            const t=stats.total, l=link?.total;
            return panel('Profil '+(i+1)+' · '+name,'Periode dan layanan global, tanpa filter kelompok',button(`data-drop="${i}"`,'Lepas','x')+facts([
                ['Episode · SEP unik',fmt(t?.samples)+' · '+fmt(t?.uniqueSep)],
                ['LOS inap',fmt(t?.los,'los')+' · n = '+fmt(t?.losN)],
                ['Tarif RS',fmt(t?.hospital,'hospital')],['INA-CBG',fmt(t?.ina,'ina')],['iDRG',fmt(t?.idrg,'idrg')],
                ['Selisih',fmt(t?.gap,'gap')],
                ...(link ? [['Dengan BAHV',fmt(l?.matched)+' / '+fmt(l?.samples)],
                    ['Dengan pending',fmt(l?.pending)+' / '+fmt(l?.samples)+' · '+fmt(l?.rate,'rate')],
                    ['Pengajuan pending',fmt(l?.amount,'amount')+' · '+fmt(l?.valued)+' / '+fmt(l?.pendingRows)+' terisi'],
                    ['Dengan dispute',fmt(l?.dispute)]]:[])
            ]));
        }).join('')}</div>${panel('Perbandingan DPJP','Volume episode bulanan. Gunakan kelompok DPJP untuk menelusuri diagnosis atau prosedur.','<div id="ci-profile"></div>')}
            ${profiles[0].link?note(joinNote):''}`;
    }
    function gridData(cfg,rows) {
        const source=catalog[cfg.source], dims=source.dimensions;
        const title=source.metrics[cfg.metric][0]+' · '+el('aggregation').selectedOptions[0].text;
        const columns = [
            ['label',dims[cfg.dimension]], ...(cfg.split?[['segment',dims[cfg.split]]]:[]),
            ['value',title,cfg.metric],['samples','n'],
        ];
        const extra = cfg.source==='episode' ?
            [['uniqueSep','SEP unik'],['los','ALOS'],['losN','n LOS'],['hospital','Tarif RS'],['hospitalN','n RS'],['ina','INA-CBG'],['inaN','n INA'],
                ['idrg','iDRG'],['idrgN','n iDRG'],['gap','Selisih'],['positive','Positif'],['negative','Negatif']] :
            cfg.source==='claim' ? [['uniqueSep','SEP unik'],['submission','Pengajuan'],['valued','Terisi'],['pending','Pending'],['amount','Rp pending'],['pendingValued','Terisi pending'],['rejected','Tidak layak'],['dispute','Dispute']] :
                [['matched','Padanan'],['pending','Dengan pending'],['rate','Proporsi'],['amount','Rp pending'],['valued','Terisi'],['pendingRows','Baris pending'],['dispute','Dispute']];
        return columns.concat(extra.filter(([k])=> (cfg.metric!==k || cfg.aggregation==='avg') && k in rows[0]));
    }
    const textColumn = k => k==='label'||k==='segment';
    function grid(cfg,rows,columns) {
        const compare = tab==='doctor' && cfg.dimension==='physician';
        return `<section class="card ci-table"><div class="card-header"> <div><h2>Angka per kelompok</h2>
            <p>${esc(catalog[cfg.source].name)} · n adalah jumlah baris atau kunci. Kolom pendukung memakai total, kecuali rerata LOS dan proporsi.</p></div></div>
            <div class="card-body"><table class="table fs-8 gy-2" id="ci-values" data-datatable="manual">
            <thead><tr>${compare?'<th>Profil</th>':''}${columns.map(([,name])=>`<th>${esc(name)}</th>`).join('')}</tr></thead>
            <tbody>${rows.map((r,i)=>`<tr>${compare?`<td>${r.label==='Belum terisi'?'—':button(`data-compare="${i}"`,doctors.includes(r.label)?'Lepas':'Bandingkan','people')}</td>`:''}
                ${columns.map(([k,,unit])=>`<td>${textColumn(k)?`<button class="ci-cell" data-pick="${i}" data-axis="${k}">${esc(r[k])}</button>`:fmt(r[k],unit||k)}</td>`).join('')}</tr>`).join('')}</tbody></table></div></section>`;
    }
    function download(cfg,rows) {
        const columns=gridData(cfg,rows);
        const cell = (v,asText) => {
            let value=String(v??'').replace(/[\r\n\t]/g,' ');
            if (asText && /^\s*[=+\-@]/.test(value)) value="'"+value;
            return '"'+value.replace(/"/g,'""')+'"';
        };
        const csv = [columns.map(([,title])=>cell(title,true)).join(';'),
            ...rows.map(row=>columns.map(([k])=>cell(row[k],textColumn(k))).join(';'))].join('\r\n');
        const link=document.createElement('a');
        link.href=URL.createObjectURL(new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'}));
        link.download=`agregat-${cfg.source}-${el('year').value}-${offset+1}.csv`;
        link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),1000);
    }
    function drillInto(row,axis,cfg) {
        const pairs = [[cfg.dimension,row.label]];
        if (cfg.split) pairs.push([cfg.split,row.segment]);
        const wanted=axis==='label'?pairs.slice(0,1):axis==='segment'?pairs.slice(1):pairs;
        for(const pair of wanted) {
            const old=drill.findIndex(([dim])=>dim===pair[0]);
            if (old!==-1) drill.splice(old,1);
            if (drill.length===2) drill.shift();
            drill.push(pair);
        }
        const dims=Object.keys(catalog[cfg.source].dimensions);
        const candidates=tab==='doctor'?['diagnosis','procedure','severity','stay',...dims]:['month',...dims];
        const dimension=candidates.find(d=>!drill.some(([k])=>k===d));
        configure({...cfg,dimension,split:'',chart:'bars',sort:'label'});
        offset=0;
        reload();
    }
    function renderBreakdown(cfg,response,overviewData,costs,profiles,params,signal) {
        const {rows,more}=response;
        const isFinance=tab==='finance', isClaims=cfg.source==='claim';
        const selected=catalog[cfg.source], dims=selected.dimensions;
        const axes=dims[cfg.dimension]+(cfg.split?' × '+dims[cfg.split]:'');
        const unit=selected.metrics[cfg.metric][0]+' · '+el('aggregation').selectedOptions[0].text;
        const canCompare=tab==='doctor' && cfg.dimension==='physician';
        let html=tab==='doctor'?note(doctorNote+(canCompare?' Pilih hingga dua nama lewat tombol Bandingkan di tabel.':' Pilih dimensi DPJP untuk membandingkan profil.'))+compareProfiles(profiles):'';
        if (overviewData?.total) {
            const t=overviewData.total;
            if (isClaims||isFinance) html+=`<div class="ci-stats">${isClaims?claimStats(overviewData):episodeStats(overviewData)}</div>`;
            if (tab==='use') html+=`<div class="ci-stats">${kpi(overviewData,'samples','Episode',fmt(t.inpatient)+' rawat inap','activity')}
                ${kpi(overviewData,'los','LOS inap',fmt(t.losN)+' LOS terisi','clock')}
                ${kpi(overviewData,'longI','SL I · LOS > 7','Episode rawat inap','arrow-up-right')}
                ${kpi(overviewData,'shortIII','SL III · LOS < 4','Episode rawat inap','arrow-down-right')}</div>`;
            html+=panel(isFinance?'Perbandingan tarif':isClaims?'Tren verifikasi':'Tren episode',
                'Pilih titik untuk menyaring bulan pulang. Bulan tanpa data dibiarkan kosong.','<div id="ci-trend"></div>');
        }
        if (isFinance || ['hospital','ina','gap','idrg'].includes(cfg.metric)) html+=note(financialNote);
        if (isClaims) html+=note(claimNote);
        if (cfg.source==='linked') html+=note(joinNote);
        if (tab==='clinical' || [cfg.dimension,cfg.split].some(k=>['procedure','diagnosis'].includes(k))) html+=note('Diagnosis dan prosedur memakai kode pertama pada daftar sumber. Pasangan yang muncul bersama tidak menunjukkan sebab akibat.');
        if (costs) {
            const list=costs.rows.filter(r=>r.value!=null).sort((a,b)=>b.value-a.value);
            html+=panel('18 komponen tarif RS','Total dan jumlah nominal terisi. Komponen kosong ditandai —.',
                `<details><summary>${list.length} komponen terisi · Lihat rincian</summary>${facts(costs.rows.map(r=>[r.label,fmt(r.value,'hospital')+' · n = '+r.samples]))}</details>`);
        }
        if (rows.length) {
            const actions=`<div class="ci-actions">${button('id="ci-export"','CSV kelompok','download')}
                ${cfg.chart!=='table'&&document.fullscreenEnabled?button('id="ci-full"','Layar penuh','arrows-fullscreen'):''}</div>`;
            const summary='Kelompok '+ (offset+1)+'–'+(offset+rows.length)+(more?' · Ada kelompok lain':'')+' · '+unit;
            html+=`<section class="ci-panel" id="ci-plot">${heading(axes,summary,actions)}
                <div id="ci-figure"></div>
                <div class="ci-actions ci-pager">${offset?button('data-step="-50"','Sebelumnya','chevron-left'):''}
                ${more?(offset<1000?button('data-step="50"','Berikutnya','chevron-right'):'Persempit filter untuk melihat kelompok lain.') : ''}</div></section>`;
            html+=grid(cfg,rows,gridData(cfg,rows));
        } else html+=note(noData)+(offset?button('data-step="-50"','Sebelumnya','chevron-left'):'');
        output.innerHTML=html;
        if (profiles.length) C.trend(el('profile'),profiles.map((p,i)=>series(p.stats,'samples','Profil '+(i+1))),'count',pickMonth);
        if (el('trend')) {
            const lines = isFinance ? [['hospital','RS'],['ina','INA-CBG'],['idrg','iDRG']] :
                isClaims ? [['pending','Pending'],['rejected','Tidak layak'],['dispute','Dispute']] : [['inpatient','Rawat inap'],['outpatient','Rawat jalan']];
            C.trend(el('trend'),lines.map(([k,label])=>series(overviewData,k,label)),isFinance?'ina':'count',pickMonth);
        }
        if (rows.length) {
            const figure=el('figure');
            if (cfg.chart==='physician') C.physician(figure,rows);
            if (cfg.chart==='relationship') C.relationship(figure,rows,axes);
            if (cfg.chart==='matrix') figure.innerHTML=C.matrix(rows,cfg.metric,cfg);
            // Keep calendar positions stable even when the query returns only a few months.
            if (cfg.chart==='terrain') C.terrain(figure,rows,cfg.metric,axes);
            if (cfg.chart==='bars' && cfg.dimension==='month' && !cfg.split) {
                const data=C.months.map((_,idx)=>rows.find(row=>+row.label===idx+1)?.value??null);
                C.trend(figure,[{name:unit,data}],cfg.metric,pickMonth);
            } else if (cfg.chart==='bars') figure.innerHTML=C.bars(rows,cfg.metric);
            table=initDataTable('#ci-values',null,10);
            if (el('full')) el('full').onclick=async()=>{
                try { if(document.fullscreenElement) await document.exitFullscreen();else await el('plot').requestFullscreen(); }
                catch { message.textContent='Layar penuh tidak tersedia.'; }
            };
            el('export').onclick=async e=>{
                const btn=e.currentTarget;
                btn.disabled=true;
                try {
                    const latest=await query(params,signal);
                    if (!signal.aborted && latest.rows.length) download(cfg,latest.rows);
                    else if (!signal.aborted) message.textContent=noData;
                } catch { if (!signal.aborted) message.textContent='Ekspor gagal. Periksa akses dan coba lagi.'; }
                finally { btn.disabled=false; }
            };
        }
        output.onclick=e=>{
            const btn=e.target.closest('[data-pick],[data-step],[data-compare],[data-drop]');
            if (!btn) return;
            const d=btn.dataset;
            if ('pick' in d) { drillInto(rows[d.pick],d.axis,cfg); return; }
            if ('step' in d) offset+=+d.step;
            if ('drop' in d) doctors.splice(+d.drop,1);
            if ('compare' in d) {
                const name=rows[d.compare].label;
                if (doctors.includes(name)) doctors=doctors.filter(v=>v!==name);
                else { if (doctors.length===2) doctors.shift(); doctors.push(name); }
            }
            reload();
        };
    }
    function clear() {
        controller?.abort();
        requestId++;
        clearTimeout(timer);
        C.dispose();
        table?.destroy();
        table=null;
        output.onclick=null;
        output.replaceChildren();
        message.textContent='';
    }
    function reload(refresh=false) {
        clear();
        if (tab==='library') return;
        const id=requestId;
        message.textContent='Memuat ringkasan…';
        output.setAttribute('aria-busy','true');
        timer=setTimeout(async()=>{
            controller=new AbortController();
            const {signal}=controller;
            const fetchData=params=>query({...params,refresh:refresh===true?'1':'0'},signal);
            const summary=(source,details={})=>fetchData({source,mode:'summary',...details});
            const timeout=setTimeout(()=>{ if(id===requestId) controller.abort(); },105000);
            try {
                if (tab==='overview') {
                    const data=await Promise.all(['episode','claim'].map(s=>catalog[s]?summary(s):null));
                    if (id===requestId) overview(...data);
                } else {
                    const cfg=chosen(), {chart,...settings}=cfg;
                    const filters={status,...focus(drill)};
                    const params={...settings,...filters,offset};
                    const [response,totals,costs,profiles]=await Promise.all([
                        fetchData(params),
                        ['use','finance','claim'].includes(tab)?summary(cfg.source,filters):null,
                        tab==='finance'&&catalog.episode.components?fetchData({source:'episode',mode:'components',...filters}):null,
                        Promise.all(doctors.map(async name=>{
                            const filter={filter:'physician',value:name};
                            const [stats,link]=await Promise.all([summary('episode',filter),catalog.linked?summary('linked',filter):null]);
                            return {name,stats,link};
                        }))
                    ]);
                    if (id===requestId) renderBreakdown(cfg,response,totals,costs,profiles,params,signal);
                }
                if (id===requestId) message.textContent='';
            } catch (error) {
                if (id!==requestId) return;
                controller.abort();
                message.textContent=error.name==='AbortError'?'Waktu habis. Persempit periode dan perbarui.':
                    error.name==='Error'?error.message:'Analisis belum dapat ditampilkan. Silakan perbarui.';
            } finally {
                clearTimeout(timeout);
                if (id===requestId) output.setAttribute('aria-busy','false');
            }
        },170);
    }
    function open() {
        tab=tabs.find(t=>t.hash===location.hash)?.dataset.tab || tabs[0].dataset.tab;
        tabs.forEach(t=>{
            const current=t.dataset.tab===tab;
            t.classList.toggle('active',current);
            if (current) t.setAttribute('aria-current','page');else t.removeAttribute('aria-current');
        });
        offset=0;status='';drill.length=0;doctors=[];
        el('work').hidden=tab==='library';
        el('library').hidden=tab!=='library';
        controls.hidden=tab==='overview'||tab==='library';
        el('status').hidden=true;
        if (!controls.hidden) configure();
        reload();
    }
    controls.onchange=e=>{
        if (e.target===el('source')) { drill.length=0;configure({source:e.target.value}); }
        else configure(chosen());
        offset=0;
        reload();
    };
    controls.onclick=e=>{
        const chip=e.target.closest('[data-remove]');
        if (!chip) return;
        drill.splice(+chip.dataset.remove,1);
        drawChips();offset=0;reload();
    };
    el('save').onclick=()=>{
        try {
            sessionStorage.setItem(favoriteKey,JSON.stringify(chosen()));
            el('restore').hidden=false;
            message.textContent='Pilihan Explorer disimpan untuk tab ini, tanpa hasil atau filter kelompok.';
        } catch { message.textContent='Penyimpanan sesi tidak tersedia.'; }
    };
    el('restore').onclick=()=>{
        const favorite=readFavorite();
        if (!favorite || !catalog[favorite.source]) { message.textContent='Sumber favorit tidak tersedia.';return; }
        drill.length=0;offset=0;status='';
        configure(favorite);reload();
    };
    form.onsubmit=e=>{e.preventDefault();offset=0;reload(true);};
    form.onchange=()=>{offset=0;reload();};
    el('status').onclick=e=>{
        const b=e.target.closest('[data-status]');
        if (b) {setStatus(b.dataset.status);offset=0;reload();}
    };
    window.addEventListener('hashchange',open);
    window.addEventListener('claim:imported',reload);
    window.addEventListener('pagehide',clear);
    window.addEventListener('pageshow',e=>{if(e.persisted)open();});
    if (window.jQuery && jQuery.fn.select2) {
        jQuery(root).find('select[data-control="select2"]').each(function(){
            const field=jQuery(this);
            if (!field.hasClass('select2-hidden-accessible')) field.select2({width:'100%',minimumResultsForSearch:0});
        }).on('change.claim',function(event){
            if (event.originalEvent || event.namespace === 'select2') return;
            this.dispatchEvent(new Event('change',{bubbles:true}));
        });
    }
    open();
})();
