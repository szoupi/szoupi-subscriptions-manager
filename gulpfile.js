// https://github.com/CodeChron/browsersync-gulp-4-express/blob/master/gulpfile.js

var gulp = require('gulp')
var browserSync = require('browser-sync').create()
// import {zip} from 'gulp-zip';
const zip = require('gulp-zip');
const replace = require('gulp-replace');
const fs = require('fs');



// dist is the distribution folder
var paths = {
	// copyFilesDist: {
	// 	src: './*.html',
	// 	dest: './dist/'
	// },
	styles: {
		src: './sass/**/*.scss',
		dest: './css'
	},
	// stylesDist: {
	// 	src: './sass/**/*.scss',
	// 	dest: './dist/css'
	// },
	images: {
		src: './img-raw/**/*.{jpg,png}',
		dest: './img'
	},
	imagesWebp: {
		src: './img-raw/**/*.{jpg,png}',
		dest: './img-raw'
	},
	scripts: {
		src: './js/**/*.js',
		dest: './js/'
	},
	scriptsDist: {
		src: './js/**/*.js',
		dest: './dist/js/'
	},
	zip_export: {
		src: '../szoupi-subscriptions-manager/**',
		dest: '/var/www/html/00_EXPORTS/plugins/szoupi-subscriptions-manager',
	}	

}

function watch() {
	//watch the styles folder and execute styles func
	// gulp.watch(paths.styles.src).on('change', browserSync.reload)
	gulp.watch('./**/*.{html,js,php,twig,yaml,scss,css,json}').on('change', browserSync.reload)
}

function browserSyncInit() {
	browserSync.init({
		proxy: 'http://localhost/wpdev2/wp-admin/plugins.php?plugin_status=all&paged=1&s',
		// browser:  ["firefox", "chromium-browser", "google-chrome"]
		browser:  ["google-chrome"]
	});

}



/*
 * Define default task that can be called by just running `gulp` from cli
 */
gulp.task('default', gulp.series(gulp.parallel(watch, browserSyncInit)))

// export plugin for wp installation, exluce files with "!"
gulp.task('zip', () => {
    const styleCss = fs.readFileSync('./szoupi-subscriptions-manager.php', 'utf8');
    const versionMatch = styleCss.match(/Version:\s*(.*)/);
    const version = versionMatch ? versionMatch[1].trim() : 'unknown';

	return gulp.src([ paths.zip_export.src, '!node_modules/**',
		'!package-lock.json',
		'!package.json',
		'!gulp*.js', 
		'!doc.txt',
		'!.vscode',
		'!.gitignore',
		], { base: '..' }) 
		.pipe(zip(`szoupi-subscriptions-manager-wp-plugin-${version}.zip`))
		.pipe(gulp.dest(paths.zip_export.dest));
});