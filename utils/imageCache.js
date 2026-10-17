/**
 * 图片缓存管理工具
 * 提供图片下载、缓存、清理等功能
 */

// 缓存键前缀
const CACHE_PREFIX = 'img_cache_';
// 最大缓存大小（默认50MB）
const MAX_CACHE_SIZE = 50 * 1024 * 1024;

/**
 * 获取图片URL（优先从缓存获取）
 * @param {String} imageUrl 原始图片URL
 * @param {String} baseURL 基础URL，用于处理相对路径
 * @param {String} defaultImage 默认图片路径
 * @returns {String} 处理后的图片URL（可能是缓存路径）
 */
export function getImageUrl(imageUrl, baseURL = '', defaultImage = '/static/spot-default.png') {
	if (!imageUrl) {
		return defaultImage;
	}
	
	// 如果是本地静态图片，直接返回，不进行缓存处理
	if (imageUrl.startsWith('/static/') || imageUrl === defaultImage) {
		return imageUrl;
	}
	
	let finalUrl;
	// 如果是完整URL(以http或https开头)
	if (imageUrl.startsWith('http')) {
		finalUrl = imageUrl;
	}
	// 检查是否是相对路径(以/开头)
	else if (imageUrl.startsWith('/')) {
		finalUrl = `${baseURL}${imageUrl}`;
	}
	// 其他情况，直接返回
	else {
		finalUrl = imageUrl;
	}
	
	// 检查图片是否已缓存
	const cacheKey = `${CACHE_PREFIX}${finalUrl}`;
	const cachedPath = uni.getStorageSync(cacheKey);
	
	if (cachedPath) {
		console.log('使用缓存图片:', cacheKey);
		return cachedPath;
	}
	
	// 如果没有缓存，触发下载并缓存
	downloadAndCacheImage(finalUrl, cacheKey);
	
	return finalUrl;
}

// 正在下载的图片记录
const downloadingImages = {};

/**
 * 下载并缓存图片
 * @param {String} url 图片URL
 * @param {String} cacheKey 缓存键名
 */
function downloadAndCacheImage(url, cacheKey) {
	// 验证URL有效性
	if (!url || typeof url !== 'string') {
		console.error('无效的图片URL:', url);
		return;
	}
	
	// 避免重复下载
	if (downloadingImages[url]) {
		return;
	}
	
	downloadingImages[url] = true;
	
	uni.downloadFile({
		url: url,
		timeout: 30000, // 30秒超时
		success: (res) => {
			if (res.statusCode === 200) {
				// 保存图片到本地缓存
				uni.saveFile({
					tempFilePath: res.tempFilePath,
					success: (saveRes) => {
						// 将本地路径保存到Storage
						uni.setStorageSync(cacheKey, saveRes.savedFilePath);
						console.log('图片缓存成功:', url);
					},
					fail: (err) => {
						console.error('保存图片失败:', url, err);
					}
				});
			} else {
				console.error('下载图片HTTP错误:', url, 'statusCode:', res.statusCode);
			}
		},
		fail: (err) => {
			console.error('下载图片失败:', url, err);
		},
		complete: () => {
			// 清除下载状态
			downloadingImages[url] = false;
		}
	});
}

/**
 * 检查图片缓存状态
 * 如果超出限制，自动清理旧缓存
 */
export function checkImageCache() {
	try {
		// 获取缓存信息
		uni.getSavedFileList({
			success: (res) => {
				const files = res.fileList || [];
				let totalSize = 0;
				let imgCacheFiles = [];
				
				// 计算图片缓存总大小
				files.forEach(file => {
					if (file.filePath.indexOf(CACHE_PREFIX) !== -1) {
						totalSize += file.size;
						imgCacheFiles.push(file);
					}
				});
				
				console.log(`图片缓存: ${imgCacheFiles.length}个文件, 总大小: ${(totalSize / 1024 / 1024).toFixed(2)}MB`);
				
				// 如果缓存超过限制，清理最旧的文件
				if (totalSize > MAX_CACHE_SIZE) {
					cleanImageCache(imgCacheFiles, totalSize - MAX_CACHE_SIZE);
				}
			}
		});
	} catch (e) {
		console.error('检查缓存出错:', e);
	}
}

/**
 * 清理图片缓存
 * @param {Array} files 缓存文件列表
 * @param {Number} sizeToClean 需要清理的大小
 */
function cleanImageCache(files, sizeToClean) {
	// 按创建时间排序
	files.sort((a, b) => a.createTime - b.createTime);
	
	let cleanedSize = 0;
	let i = 0;
	
	// 删除旧文件直到释放足够空间
	while (cleanedSize < sizeToClean && i < files.length) {
		const file = files[i];
		uni.removeSavedFile({
			filePath: file.filePath,
			success: () => {
				// 同时删除Storage中的记录
				try {
					const keys = uni.getStorageInfoSync().keys;
					keys.forEach(key => {
						if (key.startsWith(CACHE_PREFIX)) {
							const path = uni.getStorageSync(key);
							if (path === file.filePath) {
								uni.removeStorageSync(key);
							}
						}
					});
				} catch (e) {
					console.error('删除缓存记录失败:', e);
				}
			}
		});
		
		cleanedSize += file.size;
		i++;
	}
	
	console.log(`已清理缓存: ${i}个文件, ${(cleanedSize / 1024 / 1024).toFixed(2)}MB`);
}

/**
 * 清空所有图片缓存
 */
export function clearAllImageCache() {
	try {
		uni.getSavedFileList({
			success: (res) => {
				const files = res.fileList || [];
				
				files.forEach(file => {
					if (file.filePath.indexOf(CACHE_PREFIX) !== -1) {
						uni.removeSavedFile({
							filePath: file.filePath
						});
					}
				});
				
				// 清理Storage中的记录
				const keys = uni.getStorageInfoSync().keys;
				keys.forEach(key => {
					if (key.startsWith(CACHE_PREFIX)) {
						uni.removeStorageSync(key);
					}
				});
				
				console.log(`已清空所有图片缓存: ${files.length}个文件`);
			}
		});
	} catch (e) {
		console.error('清空缓存出错:', e);
	}
}

/**
 * 处理图片加载错误
 * @param {Object} item 包含image属性的对象
 * @param {String} defaultImage 默认图片路径
 */
export function handleImageError(item, defaultImage = '/static/spot-default.png') {
	console.error('图片加载失败:', item.image);
	item.image = defaultImage;
}

export default {
	getImageUrl,
	checkImageCache,
	clearAllImageCache,
	handleImageError
}; 