document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('.datatable').forEach(function(t){
    new DataTable(t,{
      pageLength:10,
      language:{
        search:'Cari:',
        lengthMenu:'Tampil _MENU_',
        info:'_START_-_END_ dari _TOTAL_',
        zeroRecords:'Data tidak ditemukan'
      }
    });
  });

  var b=document.getElementById('menuBtn');
  var sidebar=document.getElementById('sidebar');
  if(b&&sidebar){
    b.onclick=function(){
      sidebar.classList.toggle('show');
      document.body.classList.toggle('menu-open',sidebar.classList.contains('show'));
    };
    document.addEventListener('click',function(e){
      if(window.innerWidth<992 && sidebar.classList.contains('show') &&
         !sidebar.contains(e.target) && e.target!==b && !b.contains(e.target)){
        sidebar.classList.remove('show');
        document.body.classList.remove('menu-open');
      }
    });
    window.addEventListener('resize',function(){
      if(window.innerWidth>=992){
        sidebar.classList.remove('show');
        document.body.classList.remove('menu-open');
      }
    });
  }

  if(typeof chartData!=='undefined'&&document.getElementById('trxChart')){
    new Chart(document.getElementById('trxChart'),{
      type:'bar',
      data:{
        labels:chartData.map(function(x){return x.bulan;}),
        datasets:[
          {label:'Masuk',data:chartData.map(function(x){return x.masuk;})},
          {label:'Keluar',data:chartData.map(function(x){return x.keluar;})}
        ]
      },
      options:{responsive:true,maintainAspectRatio:false}
    });
  }

  if(typeof bidangChartData!=='undefined'&&document.getElementById('bidangChart')){
    var bidangValues=bidangChartData.map(function(x){return Number(x.jumlah_pengambilan);});
    var bidangLabels=bidangChartData.map(function(x){return x.bidang;});
    var pieNumberLabels={
      id:'pieNumberLabels',
      afterDatasetsDraw:function(chart){
        var ctx=chart.ctx;
        var meta=chart.getDatasetMeta(0);
        ctx.save();
        meta.data.forEach(function(arc,i){
          var value=bidangValues[i];
          if(!value) return;
          var pos=arc.tooltipPosition();
          ctx.font='700 16px Arial';
          ctx.fillStyle='#fff';
          ctx.textAlign='center';
          ctx.textBaseline='middle';
          ctx.shadowColor='rgba(0,0,0,.45)';
          ctx.shadowBlur=3;
          ctx.fillText(value.toLocaleString('id-ID'),pos.x,pos.y);
        });
        ctx.restore();
      }
    };
    new Chart(document.getElementById('bidangChart'),{
      type:'pie',
      data:{
        labels:bidangLabels,
        datasets:[{label:'Jumlah Pengambilan',data:bidangValues}]
      },
      plugins:[pieNumberLabels],
      options:{
        responsive:true,
        maintainAspectRatio:false,
        layout:{padding:10},
        plugins:{
          legend:{position:(window.innerWidth<576?'bottom':'right'),labels:{boxWidth:14,padding:12}},
          tooltip:{callbacks:{label:function(context){
            var total=context.dataset.data.reduce(function(a,b){return a+Number(b);},0);
            var value=Number(context.raw);
            var pct=total?((value/total)*100).toFixed(1):'0.0';
            return ' '+context.label+': '+value.toLocaleString('id-ID')+' pengambilan ('+pct+'%)';
          }}}
        }
      }
    });
  }

  // Fokus otomatis pada modal edit user.
  document.querySelectorAll('.modal').forEach(function(modal){
    modal.addEventListener('shown.bs.modal',function(){
      var input=modal.querySelector('input[name="full_name"]');
      if(input) input.focus();
    });
  });
});
