/* Aggregated data only. SVG geometry and chart instances live for one analysis. */
window.ClaimCharts = (() => {
    'use strict';
    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const number = new Intl.NumberFormat('id-ID', {maximumFractionDigits:2});
    const compact = new Intl.NumberFormat('id-ID', {notation:'compact', maximumFractionDigits:2});
    const money = ['hospital','ina','idrg','gap','amount','submission'];
    function format(value, metric = '', short = false) {
        if (value == null || !Number.isFinite(+value)) return '—';
        const sign = metric === 'gap' && +value > 0 ? '+' : '';
        const amount = (short ? compact : number).format(+value);
        return sign + (money.includes(metric) ? 'Rp ' : '') + amount + (metric === 'rate' ? '%' : metric === 'los' ? ' hari' : '');
    }
    const instances = [];
    function dispose() {
        while (instances.length) instances.pop().destroy();
    }
    function trend(el, series, metric, pick) {
        if (!series.some(s => s.data.some(n => n != null))) {
            el.textContent = 'Belum ada nilai pada cakupan ini.';
            return;
        }
        const data = series.map(s => ({name:escape(s.name), data:months.map((_,i) => s.data[i] == null ? null : +s.data[i])}));
        if (!window.ApexCharts) {
            el.innerHTML = months.map((m,i) => `<p>${m} · ${data.map(s => s.name+' '+format(s.data[i],metric)).join(' · ')}</p>`).join('');
            return;
        }
        const chart = new ApexCharts(el, {
            chart:{type:'line',height:268,fontFamily:'inherit',toolbar:{show:false},zoom:{enabled:false},animations:{enabled:false},
                events:{dataPointSelection:(_e,_chart,{dataPointIndex:i}) => { if (i >= 0) pick(i+1); }}},
            colors:['#087e82','#b09649','#456e93','#a63c45'], series:data,
            stroke:{width:2.6,curve:'straight'}, markers:{size:4,hover:{size:6}}, dataLabels:{enabled:false},
            xaxis:{categories:months,labels:{rotate:-40,hideOverlappingLabels:false}},
            yaxis:{labels:{formatter:n=>format(n,metric,true)}}, tooltip:{shared:false,intersect:true,y:{formatter:n=>format(n,metric)}},
            legend:{position:'top',horizontalAlign:'left'},grid:{borderColor:'#c5d8d9',strokeDashArray:3}
        });
        instances.push(chart);
        chart.render();
    }
    function spark(values, metric) {
        const nums = values.filter(v=>v!=null).map(Number);
        if (!nums.length) return '';
        const min = Math.min(...nums), span = Math.max(...nums)-min;
        let path = '', dots = '';
        values.forEach((n,i) => {
            if (n == null) return;
            const x = 4+i*12, y = span ? 27-23*(n-min)/span : 16;
            path += (i && values[i-1]!=null ? 'L':'M') + x+','+y;
            dots += `<circle cx="${x}" cy="${y}" r="2.4"><title>${months[i]} · ${format(n,metric)}</title></circle>`;
        });
        return `<svg class="ci-spark" viewBox="0 0 140 32" aria-hidden="true"><path d="${path}" fill="none" stroke="currentColor" stroke-width="2"/>${dots}</svg>`;
    }
    const key = r => [r.label, r.segment].filter(x=>x!=null).join(' · ');
    function bars(rows, metric, action = 'pick') {
        const max = Math.max(1,...rows.map(r=>Math.abs(+r.value)));
        const diverging = rows.some(r=>+r.value < 0) || metric === 'gap';
        return `<div class="ci-bars">${rows.map((row,i)=>{
            const width = Math.abs(+row.value)/max*(diverging ? 50 : 100);
            const title = escape(key(row));
            return `<button type="button" class="ci-bar" data-${action}="${i}" title="${title} · ${format(row.value,metric)}">
                <span>${title}</span><b class="${+row.value<0?'ci-minus':''}">${format(row.value,metric)}</b>
                <span class="ci-track ${diverging?'ci-diverge':''}"><i style="width:${width}%;left:${(diverging?50:0)-(+row.value<0?width:0)}%"></i></span>
                </button>`;
        }).join('')}</div>`;
    }
    function matrix(rows, metric, cfg) {
        const calendar=months.map((_,i)=>String(i+1).padStart(2,'0'));
        const columns = cfg.split==='month' ? calendar : [...new Set(rows.map(r=>r.segment))].slice(0,12);
        const lines = cfg.dimension==='month' ? calendar : [...new Set(rows.map(r=>r.label))];
        const caption=(dim,v)=>dim==='month'?months[+v-1]:escape(v);
        const max = Math.max(1,...rows.map(r=>Math.abs(+r.value)));
        return `<p>Intensitas mengikuti nilai absolut. Warna merah menunjukkan nilai negatif. Maksimal 12 kolom per tampilan. Tanda — menunjukkan nilai yang tidak tersedia pada halaman kelompok ini.</p>
            <div class="ci-matrix-wrap"><div class="ci-matrix" style="grid-template-columns:minmax(104px,auto) repeat(${columns.length},minmax(83px,1fr))">
            <span></span>${columns.map(c=>`<strong>${caption('split',c)}</strong>`).join('')}
            ${lines.map(line=>`<strong>${caption('dimension',line)}</strong>`+columns.map(col=>{
                const i=rows.findIndex(r=>r.label===line && r.segment===col);
                if (i<0 || rows[i].value==null) return '<span>—</span>';
                const r=rows[i], k = Math.abs(+r.value)/max;
                return `<button data-pick="${i}" title="${escape(key(r))} · ${format(r.value,metric)}" style="background:rgba(${r.value<0?'166,60,69':'8,126,130'},${.06+k*.39})">${format(r.value,metric,true)}</button>`;
            }).join('')).join('')}</div></div>`;
    }
    function relationship(el, rows, axes) {
        const sides = ['label','segment'].map(k=>[...new Set(rows.map(r=>r[k]))].slice(0,10));
        const connections = rows.map((r,i)=>({r,i,a:sides[0].indexOf(r.label),b:sides[1].indexOf(r.segment)}))
            .filter(({a,b})=>a>=0&&b>=0);
        const height = 52*Math.max(...sides.map(side=>side.length),3);
        const y = (s,i)=>height*(i+.5)/sides[s].length;
        const max = Math.max(1,...connections.map(({r})=>+r.samples));
        const edges = connections.map(({r,i,a,b})=>`<g tabindex="0" role="button" data-pick="${i}" data-a="${a}" data-b="${b}"
            aria-label="${escape(key(r))} · ${fmtCount(r)}">
            <title>${escape(key(r))} · ${fmtCount(r)}</title>
            <path d="M220 ${y(0,a)} C360 ${y(0,a)} 400 ${y(1,b)} 540 ${y(1,b)}" stroke-width="${Math.max(1,14*r.samples/max)}"/>
        </g>`).join('');
        const nodes=sides.map((side,s)=>side.map((value,i)=>{
            const x=s?540:220;
            return `<g data-side="${s}" data-node="${i}" tabindex="0"><circle cx="${x}" cy="${y(s,i)}" r="6"/>
                <text text-anchor="${s?'start':'end'}" x="${x+(s?16:-16)}" y="${y(s,i)+5}">${escape(String(value).slice(0,23))}<title>${escape(value)}</title></text></g>`;
        }).join('')).join('');
        el.innerHTML=`<p>Ketebalan garis menunjukkan jumlah pada pasangan yang sama. Maksimal 10 kategori di setiap sisi. Sorot label untuk mengisolasi hubungan, lalu pilih garis untuk menyaring.</p>
            <div class="ci-svg-scroll"><svg class="ci-network" viewBox="0 0 760 ${height}" aria-label="${escape(axes)}">${edges}${nodes}</svg></div><output></output>`;
        const svg=el.querySelector('svg'), details=el.querySelector('output');
        const links=[...svg.querySelectorAll('[data-pick]')];
        function hover(e) {
            const item=e.target.closest('g');
            const side=item?.dataset.side, node=item?.dataset.node;
            links.forEach(link=>link.classList.toggle('ci-dim',!!item && (side ? link.dataset[side==='0'?'a':'b']!==node : link!==item)));
            const r=rows[item?.dataset.pick];
            details.textContent=r ? key(r)+' · '+fmtCount(r) : side ? sides[+side][+node] : '';
        }
        svg.onfocusin=svg.onpointerover=hover;
        svg.onpointerleave=svg.onfocusout=()=>hover({target:svg});
        svg.onkeydown=activate;
    }
    const fmtCount = r => 'n = '+format(r.samples);
    function activate(e) {
        if ((e.key==='Enter'||e.key===' ') && e.target.hasAttribute('data-pick')) {
            e.preventDefault();
            e.target.dispatchEvent(new MouseEvent('click',{bubbles:true}));
        }
    }
    function physician(el,rows) {
        const points=rows.map((r,i)=>({r,i})).filter(({r})=>r.los!=null && +r.los>=0);
        if (!points.length) {
            el.textContent='Belum ada LOS rawat inap terisi untuk diagram ini. Periksa tabel atau pilih grafik batang.';
            return;
        }
        const maxX=Math.max(...points.map(({r})=>+r.samples)), maxY=Math.max(1,...points.map(({r})=>+r.los));
        const maxN=Math.max(...points.map(({r})=>+r.losN));
        const describe = r=>key(r)+' · '+fmtCount(r)+' · LOS '+format(r.los,'los')+' ('+format(r.losN)+' terisi) · '+format(r.gap,'gap');
        const x=n=>86+580*n, y=n=>315-260*n;
        let grid='';
        for(let step=0;step<=4;step++) {
            const k=step/4;
            grid+=`<path d="M86 ${y(k)} H666"/><text x="59" y="${y(k)+4}" text-anchor="end">${format(k*maxY)}</text>`;
        }
        const steps=Math.min(maxX,5);
        for(let step=0;step<=steps;step++) {
            const tick=Math.round(step*maxX/steps), p=x(tick/maxX);
            grid+=`<path d="M${p} 55 V315"/><text x="${p}" y="353" text-anchor="middle">${format(tick)}</text>`;
        }
        const markers=points.sort((a,b)=>+b.r.losN-a.r.losN).map(({r,i})=>{
            const color=r.gap==null?'#789095':+r.gap<0?'#a63c45':'#087e82';
            return `<circle data-pick="${i}" role="button" tabindex="0" aria-label="${escape(describe(r))}" fill="${color}"
                cx="${x(r.samples/maxX)}" cy="${y(r.los/maxY)}" r="${23*Math.sqrt(r.losN/maxN)}"><title>${escape(describe(r))}</title></circle>`;
        }).join('');
        el.innerHTML=`<p>Luas lingkaran sebanding dengan jumlah LOS inap terisi. Merah menunjukkan selisih tarif negatif, teal nol atau positif, abu-abu tanpa nilai. Kelompok tanpa LOS valid hanya tampil di tabel. Titik bisa bertumpuk.</p>
            <div class="ci-svg-scroll"><svg class="ci-bubbles" viewBox="0 0 730 395" aria-label="Volume dan rerata LOS per DPJP">
            <text x="30" y="17">LOS inap (hari)</text>${grid}${markers}<text x="376" y="388" text-anchor="middle">Episode</text></svg></div><output></output>`;
        const svg=el.querySelector('svg'), output=el.querySelector('output');
        output.textContent=describe(points[0].r);
        svg.onfocusin=svg.onpointerover=e=>{if(e.target.dataset.pick) output.textContent=describe(rows[e.target.dataset.pick]);};
        svg.onkeydown=activate;
    }

    // Orthographic projection of two categorical axes with a signed magnitude axis.
    function terrain(el, rows, metric, axes) {
        const categories = k => [...new Set(rows.map(r=>r[k]))].slice(0,8);
        const x = categories('label'), z = categories('segment');
        const points = rows.map((row,i) => ({row,i,a:x.indexOf(row.label),b:z.indexOf(row.segment)}))
            .filter(p=>p.a>=0 && p.b>=0 && p.row.value!=null);
        if (!points.length) { el.textContent = 'Belum ada nilai untuk permukaan ini.'; return; }
        const max = Math.max(...points.map(p=>Math.abs(+p.row.value))) || 1;
        el.innerHTML = `<div class="ci-space">
            <div class="ci-orbit"><span>${escape(axes)} · ${points.length} pasangan · |nilai| maksimum ${format(Math.max(...points.map(p=>Math.abs(+p.row.value))),metric)}</span>
            <label>Putar <input type="range" min="14" max="76" value="38" aria-label="Rotasi matriks"></label></div>
            <svg viewBox="0 0 840 560" aria-label="Matriks tiga dimensi. Pilih titik untuk menyaring."></svg>
            <output aria-live="polite"></output></div>
            <p>Dua sumbu dasar memuat masing-masing hingga 8 kategori pertama. Tinggi dari bidang nol menunjukkan nilai. Titik emas berada di atas, merah di bawah. Gunakan tabel untuk semua angka.</p>`;
        const svg = el.querySelector('svg'), slider=el.querySelector('input'), output=el.querySelector('output');
        const describe = i => { output.textContent = key(rows[i])+'  ·  '+format(rows[i].value,metric)+'  ·  n = '+format(rows[i].samples); };
        describe(points[0].i);
        const render = () => {
            const angle=slider.value*Math.PI/180, c=Math.cos(angle), s=Math.sin(angle);
            const coord = (i,n) => n>1 ? 340*(i/(n-1)-.5) : 0;
            const project = (a,b,h=0) => [420+a*c-b*s, 248+(a*s+b*c)*.43-h*112];
            const line = (a,b,css='grid') => `<line class="ci-${css}" x1="${a[0]}" y1="${a[1]}" x2="${b[0]}" y2="${b[1]}"/>`;
            const floor = Math.max(0,...points.map(p=>-p.row.value/max))*112;
            let grid = '';
            for (const dim of [0,1]) {
                const labels = dim ? z : x;
                labels.forEach((label,i) => {
                    const p=coord(i,labels.length), at=v=>dim?project(v,p):project(p,v);
                    const [left,baseline]=at(187);
                    const top=baseline+floor;
                    if (floor>0) grid+=line([left,baseline],[left,top],'guide');
                    grid+=line(at(-175),at(175)) + `<text x="${left}" y="${top+12}" text-anchor="${dim?'start':'end'}"
                        transform="rotate(${dim?30:-30} ${left} ${top+12})">${escape(String(label).slice(0,13))}<title>${escape(label)}</title></text>`;
                });
            }
            svg.innerHTML = grid + points.map(({a,b,i,row})=>{
                const u=coord(a,x.length), v=coord(b,z.length);
                const base=project(u,v), tip=project(u,v,+row.value/max);
                const title=escape(key(row)+' · '+format(row.value,metric));
                return {depth:base[1],html:`<g tabindex="0" role="button" aria-label="${title}" data-pick="${i}" class="${row.value<0?'ci-low':''}">
                    <title>${title}</title>${line(base,tip,'stem')}<circle cx="${tip[0]}" cy="${tip[1]}" r="8"/></g>`};
            }).sort((a,b)=>a.depth-b.depth).map(p=>p.html).join('');
        };
        slider.oninput=render;
        svg.onfocusin=svg.onpointerover=e=>{const point=e.target.closest('[data-pick]');if(point)describe(point.dataset.pick);};
        svg.onkeydown=activate;
        render();
    }
    return {physician,relationship,months,escape,format,trend,spark,bars,matrix,terrain,dispose};
})();
