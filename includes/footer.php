<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <div class="logo">
          <div class="logo-icon">🚀</div>
          引流工具商城
        </div>
        <p>专注海外华人私域流量运营，提供抖音小红书快手B站引流截流获客工具。</p>
      </div>
      <div class="footer-col">
        <h4>快速导航</h4>
        <ul>
          <li><a href="/">首页</a></li>
          <li><a href="/products.php">所有工具</a></li>
          <li><a href="/blog.php">使用教程</a></li>
          <li><a href="/order_query.php">订单查询</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>帮助中心</h4>
        <ul>
          <li><a href="#how">购买流程</a></li>
          <li><a href="javascript:alert('支付遇到问题请联系QQ客服 3639780070');">支付说明</a></li>
          <li><a href="javascript:alert('卡密使用问题请联系客服获取教程');">卡密使用</a></li>
          <li><a href="javascript:alert('工具使用问题可联系客服获取技术支持');">售后保障</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>联系我们</h4>
        <ul>
          <li><a href="tencent://message/?uin=3639780070&Site=qq&Menu=yes" target="_blank">✈️ QQ客服 3639780070</a></li>
          <li><a href="mailto:QQ:3639780070">📧 QQ:3639780070</a></li>
          <li><a href="javascript:void(0)">工作时间：24/7在线</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© 2026 adlkwl.com 版权所有 | 本站仅提供工具销售，不承担任何使用责任</p>
    </div>
  </div>
</footer>

<script>
// 币种切换
const currencyBtns = document.querySelectorAll('.currency-switch button');
const cnyPrices = document.querySelectorAll('.price-cny');
const usdPrices = document.querySelectorAll('.price-usd');
currencyBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    currencyBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    if(btn.dataset.currency === 'usd'){
      cnyPrices.forEach(el => el.style.display = 'none');
      usdPrices.forEach(el => el.style.display = 'block');
      localStorage.setItem('currency', 'usd');
    }else{
      cnyPrices.forEach(el => el.style.display = 'block');
      usdPrices.forEach(el => el.style.display = 'none');
      localStorage.setItem('currency', 'cny');
    }
  })
})
const saved = localStorage.getItem('currency') || 'cny';
if(saved === 'usd') document.querySelector('.currency-switch button[data-currency="usd"]').click();
</script>
</body>
</html>
