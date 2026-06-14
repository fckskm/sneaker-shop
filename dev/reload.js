// перезагружает страницу, если файлы проекта изменились
// подключается только в dev (см. header.php)

(function () {
    var last = 0;

    setInterval(function () {
        fetch('/dev/watch.php')
            .then(function (r) { return r.text(); })
            .then(function (t) {
                var v = parseInt(t, 10);
                if (!last) { last = v; return; }
                if (v > last) {
                    location.reload();
                }
            })
            .catch(function () { /* не страшно если разок не ответил */ });
    }, 700);
})();
