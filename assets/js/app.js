(() => {
  const toggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('is-open'));
  document.querySelectorAll('[data-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.password);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    button.innerHTML = `<i class="bi bi-eye${input.type === 'password' ? '' : '-slash'}"></i>`;
  }));
  if (window.ndCharts && window.Chart) {
    const trend = document.getElementById('trendChart');
    const status = document.getElementById('statusChart');
    const priority = document.getElementById('priorityChart');
    if (trend) new Chart(trend, {type:'line',data:{labels:window.ndCharts.trend.labels,datasets:[{data:window.ndCharts.trend.values,label:'Tickets',borderColor:'#4d77f6',backgroundColor:'rgba(77,119,246,.10)',fill:true,tension:.38,pointRadius:3,pointBackgroundColor:'#fff',pointBorderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{displayColors:false}},scales:{x:{grid:{display:false},ticks:{color:'#8892a5'}},y:{beginAtZero:true,ticks:{precision:0,color:'#8892a5'},grid:{color:'#eef1f6'}}}}});
    if (status) new Chart(status, {type:'doughnut',data:{labels:window.ndCharts.status.labels,datasets:[{data:window.ndCharts.status.values,backgroundColor:['#4d77f6','#f4aa3c','#8358d4','#e66c63','#45b88a','#9aa5b7'],borderWidth:0,hoverOffset:4}]},options:{responsive:true,maintainAspectRatio:false,cutout:'72%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,pointStyle:'circle',padding:16,color:'#657086',font:{size:11}}}}}});
    if (priority) new Chart(priority, {type:'bar',data:{labels:window.ndCharts.priority.labels,datasets:[{data:window.ndCharts.priority.values,backgroundColor:['#e66c63','#efa83e','#6882da','#49ac7f'],borderRadius:5,maxBarThickness:22}]},options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{displayColors:false}},scales:{x:{beginAtZero:true,ticks:{precision:0,color:'#8892a5'},grid:{color:'#eef1f6'}},y:{grid:{display:false},ticks:{color:'#657086'}}}}});
  }
})();
