const gulp = require('gulp');
const replace = require("gulp-replace");

// 同期的に処理してくれる（ distで使用している ）
var runSequence = require('run-sequence');

gulp.task('dist', function() {
    return gulp.src(
            [
							'./inc/**',
							'./admin/**',
							'./vendor/**',
							'./*.php',
							'./*.txt',
							'./*.png',
            ],
            // Keep PNG and .mo files as raw bytes; UTF-8 decoding would corrupt them.
            // PNG と .mo の内容を UTF-8 として読み直して破損させない。
            { base: './', encoding: false }
        )
        .pipe( gulp.dest( 'dist/vk-plugin-beta-tester' ) ); // distディレクトリに出力
} );
