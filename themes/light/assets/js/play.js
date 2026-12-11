/* 播放器：m3u8 走 hls.js（Safari/iOS 用原生 HLS），mp4 直接给 video.src；播完自动下一集 */
(function () {
  var video = document.getElementById('player');
  if (!video || !window.PLAY_URL) return;

  var src = window.PLAY_URL;
  var isHls = /\.m3u8(\?|$)/i.test(src);

  if (!isHls) {
    // 演示/直链 mp4 等普通视频
    video.src = src;
  } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
    video.src = src;
  } else if (window.Hls && window.Hls.isSupported()) {
    var hls = new window.Hls({ maxBufferLength: 20, backBufferLength: 10, enableWorker: true });
    hls.loadSource(src);
    hls.attachMedia(video);
  } else {
    video.src = src;
  }

  // 短剧基本是竖屏单手操作：点画面暂停/继续
  video.addEventListener('click', function () {
    if (video.paused) { video.play(); } else { video.pause(); }
  });

  video.addEventListener('ended', function () {
    if (window.NEXT_URL) window.location.href = window.NEXT_URL;
  });
})();
