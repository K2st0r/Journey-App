<template>
	<view class="container">
		<!-- 悬浮返回按钮和标题 -->
		<view class="floating-controls" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @click="goBack">
				<text class="back-icon">〈</text>
			</view>
			<view class="floating-title">
				<text>{{ heritage.name }} · 3D模型</text>
			</view>
		</view>
		
		<view class="loading-container" v-if="loading">
			<view class="loading-animation">
				<view class="cube">
					<view class="face front"></view>
					<view class="face back"></view>
					<view class="face top"></view>
					<view class="face bottom"></view>
					<view class="face left"></view>
					<view class="face right"></view>
				</view>
			</view>
			<view class="loading-text">正在加载3D模型</view>
			<view class="loading-tips">加载时间取决于模型复杂度和网络状况</view>
		</view>
		
		<view class="model-container" v-else>
			<!-- 使用c-3d-model组件展示3D模型 -->
			<c-3d-model 
				ref="modelRef" 
				:height="modelHeight" 
				:src="modelSrc"
				:environmentSrc="environmentSrc"
				:decoderPath="decoderPath"
				:autoRotate="rotate"
				:modelScale="modelScale"
				:ambientLight="0.6"
				:modelPosition="modelPosition"
				@loaded="onModelLoaded"
				@error="onModelError"
			></c-3d-model>
			
			<view class="controls">
				<view class="control-btn zoom-in" @click="zoomIn">
					<text class="control-icon">+</text>
				</view>
				<view class="control-btn zoom-out" @click="zoomOut">
					<text class="control-icon">-</text>
				</view>
				<view class="control-btn rotate" @click="toggleAutoRotate">
					<text class="control-icon">↻</text>
				</view>
				<view class="control-btn reset" @click="resetView">
					<text class="control-icon">⟲</text>
				</view>
			</view>
			
			<view class="info-panel" style="bottom: 120rpx;">
				<view class="info-header">
					<text class="info-title">模型信息</text>
					<text class="toggle-btn" @click="toggleInfoPanel">{{ showInfo ? '收起' : '展开' }}</text>
				</view>
				<view class="info-content" v-if="showInfo">
					<view class="info-item">
						<text class="info-label">模型名称</text>
						<text class="info-value">{{ heritage.name }}</text>
					</view>
					<view class="info-item">
						<text class="info-label">多边形数</text>
						<text class="info-value">{{ modelInfo.polygons }}</text>
					</view>
					<view class="info-item">
						<text class="info-label">材质数量</text>
						<text class="info-value">{{ modelInfo.materials }}</text>
					</view>
					<view class="info-item">
						<text class="info-label">扫描日期</text>
						<text class="info-value">{{ modelInfo.scanDate }}</text>
					</view>
					<view class="info-desc">{{ modelInfo.description }}</view>
				</view>
			</view>
		</view>
		
		<view class="action-bar">
			<button class="action-btn download" @click="downloadModel" :class="{ 'downloading': isDownloading }">
				<text class="btn-icon" v-if="!isDownloading">↓</text>
				<text class="btn-icon progress-icon" v-else>{{ downloadProgress }}%</text>
				<text v-if="!isDownloading">下载模型</text>
				<text v-else>下载中...</text>
			</button>
			<button class="action-btn share" @click="shareModel">
				<text class="btn-icon">⇪</text>
				<text>分享</text>
			</button>
			<button class="action-btn ar" @click="viewInAR">
				<text class="btn-icon">AR</text>
				<text>查看</text>
			</button>
		</view>
		
		<!-- 分享面板 -->
		<view class="share-panel" v-if="showSharePanel" @tap.stop="closeSharePanel">
			<view class="share-content" @tap.stop>
				<view class="share-header">
					<text class="share-title">分享到</text>
					<view class="close-btn" @tap="closeSharePanel">
						<uni-icons type="closeempty" size="20" color="#333"></uni-icons>
					</view>
				</view>
				
				<view class="share-options">
					<view class="share-item" @tap="shareToWeChat('friend')">
						<view class="share-icon wechat">
							<image src="/static/share/wechat.png" mode="aspectFit"></image>
						</view>
						<text>微信好友</text>
					</view>
					<view class="share-item" @tap="shareToWeChat('timeline')">
						<view class="share-icon moments">
							<image src="/static/share/friend.png" mode="aspectFit"></image>
						</view>
						<text>朋友圈</text>
					</view>
					<view class="share-item" @tap="shareToQQ('friend')">
						<view class="share-icon qq">
							<image src="/static/share/QQ.png" mode="aspectFit"></image>
						</view>
						<text>QQ好友</text>
					</view>
					<view class="share-item" @tap="shareToQQ('zone')">
						<view class="share-icon qzone">
							<image src="/static/share/qzone.png" mode="aspectFit"></image>
						</view>
						<text>QQ空间</text>
					</view>
					<view class="share-item" @tap="generatePoster">
						<view class="share-icon poster">
							<image src="/static/share/post.png" mode="aspectFit"></image>
						</view>
						<text>生成海报</text>
					</view>
					<view class="share-item" @tap="copyLink">
						<view class="share-icon link">
							<image src="/static/share/link.png" mode="aspectFit"></image>
						</view>
						<text>复制链接</text>
					</view>
				</view>
				
				<view class="share-cancel" @tap="closeSharePanel">
					<text>取消</text>
				</view>
			</view>
		</view>
		
		<!-- 海报弹窗 -->
		<view class="poster-modal" v-if="showPoster" @tap.stop="closePoster">
			<view class="poster-content" @tap.stop>
				<view class="close-poster" @tap="closePoster">
					<uni-icons type="closeempty" size="24" color="#fff"></uni-icons>
				</view>
				<view class="poster-image">
					<image :src="posterUrl" mode="widthFix"></image>
				</view>
				<view class="poster-actions">
					<button class="save-btn" @tap="savePoster">保存到相册</button>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	// 导入3D模型组件
	import c3dModel from '@/uni_modules/c-3d-model/components/c-3d-model/c-3d-model.vue'
	import uniIcons from '@/uni_modules/uni-icons/components/uni-icons/uni-icons.vue'
	
	export default {
		components: {
			'c-3d-model': c3dModel,
			uniIcons
		},
		data() {
			return {
				heritageId: '',
				heritage: {
					name: '加载中...',
					image: ''
				},
				loading: true,
				showInfo: false,
				modelInfo: {
					polygons: '18,452',
					materials: '7',
					scanDate: '2023-05-12',
					description: '该模型通过高精度激光扫描仪获取，并经过后期处理优化而成，保留了文物的细节特征和纹理信息。'
				},
				// 文物名称到模型文件的映射
				heritageModelMap: {
					'黑陶壶': 'hu.glb',
					'日照黑陶壶': 'hu.glb',
					'黑陶鼎': 'ding.glb',
					'黑陶鬹': 'ge.glb',
					'蛋壳黑陶镂空高柄杯': 'bei.glb',
					'铜镜': 'bi.glb',
					'釐伯鬲': 'bo.glb',
					'龟座凤形铜灯': 'deng.glb'
				},
				// 模型文件大小映射（MB）
				modelFileSizeMap: {
					'hu.glb': 14.2,
					'ding.glb': 14.1,
					'ge.glb': 15.3,
					'bei.glb': 9.0,
					'bi.glb': 17.1,
					'bo.glb': 16.4,
					'deng.glb': 14.0
				},
				// 3D模型相关参数
				rotate: false,
				modelHeight: '100vh',
				modelSrc: '/static/model/hu.glb', // 默认模型，会根据文物动态更新
				environmentSrc: 'https://mp-eeab6da6-80cd-4e80-844a-66b2a7203834.cdn.bspapp.com/cloudstorage/b45a40ff-e04f-43d7-afea-399e398ee35a.hdr',
				decoderPath: 'https://cloud.vuedata.wang/draco/',
				modelScale: [0.3, 0.3, 0.3],
				modelPosition: [0, 0.12, 0],
				scale: 0.5,
				statusBarHeight: 20,
				// 分享相关数据
				showSharePanel: false,
				showPoster: false,
				posterUrl: '',
				// 下载相关数据
				isDownloading: false,
				downloadProgress: 0,
				downloadTask: null
			}
		},
		onLoad(options) {
			// 获取状态栏高度以适应不同设备
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight || 20;
            
			if (options.id) {
				this.heritageId = options.id;
				
				// 如果传递了文物名称，直接使用它来设置模型
				if (options.name) {
					const heritageName = decodeURIComponent(options.name);
					console.log('接收到文物名称:', heritageName);
					this.heritage.name = heritageName;
					this.setModelByHeritageName(heritageName);
				}
				
				this.fetchHeritageData();
			} else {
				uni.showToast({
					title: '参数错误',
					icon: 'none'
				});
				setTimeout(() => {
					uni.navigateBack();
				}, 1500);
			}
			
			// 输出模型路径信息用于调试
			console.log('初始模型路径:', this.modelSrc);
			
			// 模拟渐进式加载过程
			setTimeout(() => {
				this.loading = false;
				// 输出最终模型路径
				console.log('最终模型路径:', this.modelSrc);
				// 添加振动反馈提示模型已加载
				uni.vibrateShort({
					success: function() {
						console.log('模型加载完成振动反馈');
					}
				});
			}, 2500);
		},
		onUnload() {
			// 离开页面时释放3D资源
			if (this.$refs.modelRef) {
				this.$refs.modelRef.call('dispose');
			}
			
			// 取消下载任务
			if (this.downloadTask && this.isDownloading) {
				this.downloadTask.abort();
				this.downloadTask = null;
			}
		},
		methods: {
			fetchHeritageData() {
				// 这里应当从API获取数据
				// 模拟数据获取
				setTimeout(() => {
					// 只在没有接收到名称参数时才设置默认名称
					if (!this.heritage.name || this.heritage.name === '加载中...') {
						this.heritage = {
							id: this.heritageId,
							name: '日照黑陶壶',
							image: '/static/heritage-sample.jpg' // 使用静态图片示意
						};
						// 根据文物名称设置对应的3D模型
						this.setModelByHeritageName(this.heritage.name);
					} else {
						// 如果已经有名称了，只更新其他属性
						this.heritage = {
							...this.heritage,
							id: this.heritageId,
							image: '/static/heritage-sample.jpg'
						};
					}
				}, 500);
			},
			
			// 根据文物名称设置对应的3D模型
			setModelByHeritageName(heritageName) {
				console.log('开始设置模型，文物名称:', heritageName);
				console.log('可用的文物模型映射:', this.heritageModelMap);
				
				// 查找对应的模型文件
				const modelFile = this.heritageModelMap[heritageName];
				
				if (modelFile) {
					this.modelSrc = `/static/model/${modelFile}`;
					console.log(`✅ 已设置文物"${heritageName}"的模型路径为: ${this.modelSrc}`);
					
					// 更新模型信息
					this.updateModelInfo(heritageName, modelFile);
				} else {
					// 如果没有找到对应的模型，使用默认模型
					console.warn(`⚠️ 未找到文物"${heritageName}"对应的模型，尝试模糊匹配...`);
					
					// 尝试模糊匹配
					const fuzzyMatch = Object.keys(this.heritageModelMap).find(key => 
						heritageName.includes(key) || key.includes(heritageName)
					);
					
					if (fuzzyMatch) {
						this.modelSrc = `/static/model/${this.heritageModelMap[fuzzyMatch]}`;
						console.log(`✅ 通过模糊匹配找到文物"${heritageName}"对应的模型: ${this.modelSrc}`);
						this.updateModelInfo(heritageName, this.heritageModelMap[fuzzyMatch]);
					} else {
						this.modelSrc = '/static/model/hu.glb'; // 默认使用黑陶壶模型
						console.log(`⚠️ 无法匹配，使用默认模型: ${this.modelSrc}`);
						this.updateModelInfo(heritageName, 'hu.glb');
					}
				}
			},
			
			// 更新模型信息
			updateModelInfo(heritageName, modelFile) {
				// 根据不同的模型文件更新模型信息
				const modelInfoMap = {
					'hu.glb': {
						polygons: '18,452',
						materials: '7',
						scanDate: '2023-05-12',
						description: '黑陶壶的3D模型，通过高精度激光扫描仪获取，保留了器物的细节特征和纹理信息。'
					},
					'ding.glb': {
						polygons: '22,156',
						materials: '8',
						scanDate: '2023-05-15',
						description: '黑陶鼎的3D模型，展现了古代炊具的典型造型和工艺特色。'
					},
					'ge.glb': {
						polygons: '19,863',
						materials: '6',
						scanDate: '2023-05-18',
						description: '黑陶鬹的3D模型，体现了古代酒器的独特造型和精湛工艺。'
					},
					'bei.glb': {
						polygons: '25,741',
						materials: '9',
						scanDate: '2023-05-20',
						description: '蛋壳黑陶镂空高柄杯的3D模型，展现了精美的镂空工艺和轻薄如蛋壳的工艺水平。'
					},
					'bi.glb': {
						polygons: '16,325',
						materials: '5',
						scanDate: '2023-05-22',
						description: '铜镜的3D模型，展现了古代铜镜的精美纹饰和光滑镜面。'
					},
					'bo.glb': {
						polygons: '20,487',
						materials: '7',
						scanDate: '2023-05-25',
						description: '釐伯鬲的3D模型，体现了青铜器的典型造型和铸造工艺。'
					},
					'deng.glb': {
						polygons: '24,193',
						materials: '8',
						scanDate: '2023-05-28',
						description: '龟座凤形铜灯的3D模型，展现了古代灯具的精美造型和复杂工艺。'
					}
				};
				
				// 更新模型信息
				if (modelInfoMap[modelFile]) {
					this.modelInfo = modelInfoMap[modelFile];
				}
			},
			goBack() {
				uni.navigateBack();
			},
			toggleInfoPanel() {
				this.showInfo = !this.showInfo;
				// 添加触感反馈
				uni.vibrateShort();
			},
			zoomIn() {
				this.scale = Math.min(2.0, this.scale + 0.1);
				this.updateModel();
				// 添加触感反馈
				uni.vibrateShort();
			},
			zoomOut() {
				this.scale = Math.max(0.5, this.scale - 0.1);
				this.updateModel();
				// 添加触感反馈
				uni.vibrateShort();
			},
			toggleAutoRotate() {
				this.rotate = !this.rotate;
				// 添加触感反馈
				uni.vibrateShort();
				uni.showToast({
					title: this.rotate ? '已开启自动旋转' : '已关闭自动旋转',
					icon: 'none'
				});
			},
			resetView() {
				this.scale = 0.5;
				this.modelScale = [0.5, 0.5, 0.5];
				this.rotate = false;
				// 添加触感反馈
				uni.vibrateShort();
				uni.showToast({
					title: '已重置视图',
					icon: 'none'
				});
			},
			updateModel() {
				this.modelScale = [this.scale, this.scale, this.scale];
			},
			onModelLoaded() {
				console.log('3D模型加载完成');
				uni.showToast({
					title: '模型加载完成',
					icon: 'success'
				});
			},
			onModelError(error) {
				console.error('3D模型加载错误:', error);
				uni.showToast({
					title: '模型加载失败',
					icon: 'none'
				});
			},
			downloadModel() {
				// 获取当前模型文件名
				const currentModelFile = this.getCurrentModelFileName();
				const fileSize = this.modelFileSizeMap[currentModelFile] || 14.0;
				
				// 如果正在下载，显示下载状态
				if (this.isDownloading) {
					uni.showToast({
						title: `下载中...${this.downloadProgress}%`,
						icon: 'none'
					});
					return;
				}
				
				uni.showModal({
					title: '下载3D模型',
					content: `模型文件："${this.heritage.name}"\n文件大小：${fileSize}MB\n确认下载到本地吗？`,
					confirmText: '下载',
					cancelText: '取消',
					success: (res) => {
						if (res.confirm) {
							this.startRealDownload(currentModelFile);
						}
					}
				});
			},
			
			// 获取当前模型文件名
			getCurrentModelFileName() {
				// 从modelSrc中提取文件名
				const srcParts = this.modelSrc.split('/');
				return srcParts[srcParts.length - 1] || 'hu.glb';
			},
			
			// 开始真实下载
			startRealDownload(modelFile) {
				this.isDownloading = true;
				this.downloadProgress = 0;
				
				// 构建下载URL - 优先使用绝对路径，兼容不同平台
				let downloadUrl;
				
				// #ifdef H5
				// H5平台使用完整URL
				downloadUrl = `${window.location.origin}/static/model/${modelFile}`;
				// #endif
				
				// #ifndef H5
				// 小程序和App平台使用相对路径
				downloadUrl = `/static/model/${modelFile}`;
				// #endif
				
				console.log('开始下载模型文件:', downloadUrl);
				
				// 显示下载进度
				uni.showLoading({
					title: '准备下载...',
					mask: true
				});
				
				// 创建下载任务
				this.downloadTask = uni.downloadFile({
					url: downloadUrl,
					success: (downloadResult) => {
						console.log('下载完成:', downloadResult);
						this.handleDownloadSuccess(downloadResult, modelFile);
					},
					fail: (error) => {
						console.error('下载失败:', error);
						this.handleDownloadError(error);
					}
				});
				
				// 监听下载进度
				if (this.downloadTask) {
					this.downloadTask.onProgressUpdate((progressResult) => {
						const progress = Math.round((progressResult.progress || 0));
						this.downloadProgress = progress;
						
						uni.showLoading({
							title: `下载中 ${progress}%`,
							mask: true
						});
						
						console.log(`下载进度: ${progress}%`);
					});
				}
			},
			
			// 处理下载成功
			handleDownloadSuccess(downloadResult, modelFile) {
				this.isDownloading = false;
				uni.hideLoading();
				
				if (downloadResult.statusCode === 200) {
					const tempFilePath = downloadResult.tempFilePath;
					
					// 尝试保存文件到本地
					uni.saveFile({
						tempFilePath: tempFilePath,
						success: (saveResult) => {
							console.log('文件保存成功:', saveResult.savedFilePath);
							
							uni.showModal({
								title: '下载完成',
								content: `"${this.heritage.name}"的3D模型已下载完成！\n\n文件已保存到本地存储。`,
								showCancel: false,
								confirmText: '知道了',
								success: () => {
									// 添加振动反馈
									uni.vibrateShort();
								}
							});
						},
						fail: (saveError) => {
							console.error('文件保存失败:', saveError);
							
							// 即使保存失败，下载也是成功的，用户可以在临时目录找到文件
							uni.showModal({
								title: '下载完成',
								content: `"${this.heritage.name}"的3D模型下载完成！\n\n文件临时保存位置:\n${tempFilePath}`,
								showCancel: false,
								confirmText: '知道了'
							});
						}
					});
				} else {
					this.handleDownloadError({
						errMsg: `下载失败，状态码: ${downloadResult.statusCode}`
					});
				}
			},
			
			// 处理下载错误
			handleDownloadError(error) {
				this.isDownloading = false;
				this.downloadProgress = 0;
				uni.hideLoading();
				
				console.error('下载错误详情:', error);
				
				let errorMessage = '下载失败，请检查网络连接';
				
				if (error.errMsg) {
					if (error.errMsg.includes('network')) {
						errorMessage = '网络连接失败，请检查网络状态';
					} else if (error.errMsg.includes('permission')) {
						errorMessage = '没有存储权限，请授权后重试';
					} else if (error.errMsg.includes('space')) {
						errorMessage = '存储空间不足，请清理后重试';
					}
				}
				
				uni.showModal({
					title: '下载失败',
					content: errorMessage,
					showCancel: true,
					confirmText: '重试',
					cancelText: '取消',
					success: (res) => {
						if (res.confirm) {
							// 重新下载
							const modelFile = this.getCurrentModelFileName();
							setTimeout(() => {
								this.startRealDownload(modelFile);
							}, 500);
						}
					}
				});
			},
			
			// 取消下载
			cancelDownload() {
				if (this.downloadTask && this.isDownloading) {
					this.downloadTask.abort();
					this.isDownloading = false;
					this.downloadProgress = 0;
					uni.hideLoading();
					
					uni.showToast({
						title: '已取消下载',
						icon: 'none'
					});
				}
			},
			shareModel() {
				this.showSharePanel = true;
			},
			
			// 关闭分享面板
			closeSharePanel() {
				this.showSharePanel = false;
			},

			// 分享到微信
			shareToWeChat(scene) {
				// 构建分享参数
				const shareParams = {
					provider: 'weixin',
					scene: scene === 'timeline' ? 'WXSenceTimeline' : 'WXSceneSession',
					type: 0,
					title: `${this.heritage.name} · 3D模型`,
					summary: `查看${this.heritage.name}的精美3D模型，体验文物的立体之美。`,
					imageUrl: this.heritage.image,
					href: `https://api.zwolno.icu/api/share.php?id=${this.heritage.id}&type=3d-model`,
					success: () => {
						this.closeSharePanel();
						uni.showToast({
							title: '分享成功',
							icon: 'success'
						});
					},
					fail: (err) => {
						console.error('分享失败:', err);
						uni.showToast({
							title: '分享失败',
							icon: 'none'
						});
					}
				};
				
				// 调用分享API
				uni.share(shareParams);
			},

			// 分享到QQ
			shareToQQ(scene) {
				// 构建分享参数
				const shareParams = {
					provider: 'qq',
					scene: scene === 'zone' ? 'QQSenceQZone' : 'QQSceneSession',
					type: 0,
					title: `${this.heritage.name} · 3D模型`,
					summary: `查看${this.heritage.name}的精美3D模型，体验文物的立体之美。`,
					imageUrl: this.heritage.image,
					href: `https://api.zwolno.icu/api/share.php?id=${this.heritage.id}&type=3d-model`,
					success: () => {
						this.closeSharePanel();
						uni.showToast({
							title: '分享成功',
							icon: 'success'
						});
					},
					fail: (err) => {
						console.error('分享失败:', err);
						uni.showToast({
							title: '分享失败',
							icon: 'none'
						});
					}
				};
				
				// 调用分享API
				uni.share(shareParams);
			},

			// 生成海报
			async generatePoster() {
				uni.showLoading({
					title: '正在生成海报...'
				});
				
				try {
					// 这里应该调用后端API生成海报
					// 为简化演示，这里直接使用文物图片作为海报图片
					await new Promise(resolve => setTimeout(resolve, 1000)); // 模拟生成海报的延迟
					
					this.posterUrl = this.heritage.image;
					this.closeSharePanel();
					this.showPoster = true;
					
				} catch (error) {
					console.error('生成海报失败:', error);
					uni.showToast({
						title: '生成海报失败',
						icon: 'none'
					});
				} finally {
					uni.hideLoading();
				}
			},

			// 复制链接
			copyLink() {
				const shareLink = `https://api.zwolno.icu/api/share.php?id=${this.heritage.id}&type=3d-model`;
				
				uni.setClipboardData({
					data: shareLink,
					success: () => {
						this.closeSharePanel();
						uni.showToast({
							title: '链接已复制',
							icon: 'success'
						});
					},
					fail: () => {
						uni.showToast({
							title: '复制失败',
							icon: 'none'
						});
					}
				});
			},

			// 保存海报到相册
			savePoster() {
				uni.showLoading({
					title: '正在保存...'
				});
				
				// 保存图片到相册
				uni.saveImageToPhotosAlbum({
					filePath: this.posterUrl,
					success: () => {
						uni.hideLoading();
						uni.showToast({
							title: '已保存到相册',
							icon: 'success'
						});
					},
					fail: (err) => {
						uni.hideLoading();
						console.error('保存失败:', err);
						
						// 如果是权限问题
						if (err.errMsg && err.errMsg.indexOf('auth deny') >= 0) {
							uni.showModal({
								title: '提示',
								content: '保存失败，请授权相册访问权限',
								confirmText: '去设置',
								success: (res) => {
									if (res.confirm) {
										uni.openSetting();
									}
								}
							});
						} else {
							uni.showToast({
								title: '保存失败',
								icon: 'none'
							});
						}
					}
				});
			},

			// 关闭海报弹窗
			closePoster() {
				this.showPoster = false;
			},
			viewInAR() {
				uni.showModal({
					title: 'AR查看',
					content: '即将打开AR模式查看文物，请确保有足够的空间并保持设备稳定',
					success: (res) => {
						if (res.confirm) {
							// 构建AR场景URL - 这里可以根据不同文物使用不同的AR场景
							const sceneId = 'P2237DGWJ5i5BIYMbBWBBL7a0m9ly86W';
							const arUrl = `https://www.kivicube.com/scenes/${sceneId}`;
							
							// 跳转到AR网页视图
							const arTitle = `${this.heritage.name} AR体验`;
							uni.navigateTo({
								url: '/pages/AR/ARWebview?url=' + encodeURIComponent(arUrl) + '&title=' + encodeURIComponent(arTitle),
								success: () => {
									console.log('跳转到AR页面成功');
								},
								fail: (err) => {
									console.error('跳转失败:', err);
									// 失败时直接打开外部链接
									plus.runtime.openURL(arUrl);
								}
							});
						}
					}
				});
			}
		}
	}
</script>

<style lang="scss">
	.container {
		width: 100%;
		height: 100vh;
		position: relative;
		background-color: #f7f7f7;
	}
	
	.floating-controls {
		position: fixed;
		top: 0;
		left: 0;
		width: 100%;
		height: auto;
		display: flex;
		align-items: center;
		padding: var(--status-bar-height, 20px) 30rpx 0;
		box-sizing: border-box;
		z-index: 10;
		
		.back-btn {
			width: 70rpx;
			height: 70rpx;
			border-radius: 50%;
			background-color: rgba(255, 255, 255, 0.9);
			display: flex;
			justify-content: center;
			align-items: center;
			transition: all 0.3s ease;
			box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.15);
			margin: 20rpx 0;
			
			&:active {
				transform: scale(0.92);
				background-color: rgba(255, 255, 255, 1);
			}
			
			.back-icon {
				font-size: 38rpx;
				color: #1E88E5;
				font-weight: bold;
			}
		}
		
		.floating-title {
			background-color: rgba(255, 255, 255, 0.9);
			backdrop-filter: blur(10px);
			border-radius: 40rpx;
			padding: 12rpx 30rpx;
			margin-left: 20rpx;
			box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.1);
			max-width: 65%;
			
			text {
				font-size: 30rpx;
				font-weight: bold;
				color: #333333;
				white-space: nowrap;
				overflow: hidden;
				text-overflow: ellipsis;
				display: block;
			}
		}
	}
	
	.loading-container {
		position: absolute;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(255, 255, 255, 0.98);
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		z-index: 100;
		animation: fadeIn 0.5s ease;
		
		.loading-animation {
			perspective: 800px;
			height: 220rpx;
			width: 220rpx;
			position: relative;
			margin-bottom: 50rpx;
			
			.cube {
				width: 120rpx;
				height: 120rpx;
				position: absolute;
				top: 50%;
				left: 50%;
				margin-top: -60rpx;
				margin-left: -60rpx;
				transform-style: preserve-3d;
				animation: rotate 6s infinite linear;
				
				.face {
					position: absolute;
					width: 100%;
					height: 100%;
					opacity: 0.9;
					border-radius: 6rpx;
					box-shadow: inset 0 0 20rpx rgba(255, 255, 255, 0.3);
				}
				
				.front {
					background: linear-gradient(45deg, #1E88E5, #00ACC1);
					transform: translateZ(60rpx);
				}
				
				.back {
					background: linear-gradient(45deg, #00ACC1, #1E88E5);
					transform: rotateY(180deg) translateZ(60rpx);
				}
				
				.top {
					background: linear-gradient(45deg, #FFA000, #1E88E5);
					transform: rotateX(90deg) translateZ(60rpx);
				}
				
				.bottom {
					background: linear-gradient(45deg, #1E88E5, #FFA000);
					transform: rotateX(-90deg) translateZ(60rpx);
				}
				
				.left {
					background: linear-gradient(45deg, #00ACC1, #1E88E5);
					transform: rotateY(-90deg) translateZ(60rpx);
				}
				
				.right {
					background: linear-gradient(45deg, #1E88E5, #00ACC1);
					transform: rotateY(90deg) translateZ(60rpx);
				}
			}
		}
		
		.loading-text {
			font-size: 34rpx;
			font-weight: bold;
			color: #1E88E5;
			margin-bottom: 20rpx;
			letter-spacing: 1px;
			position: relative;
			
			&:after {
				content: '';
				position: absolute;
				bottom: -8rpx;
				left: 50%;
				transform: translateX(-50%);
				width: 120%;
				height: 2rpx;
				background: linear-gradient(to right, transparent, rgba(30, 136, 229, 0.3), transparent);
			}
		}
		
		.loading-tips {
			font-size: 26rpx;
			color: #666666;
			opacity: 0.8;
			max-width: 80%;
			text-align: center;
			animation: breathe 2s infinite ease-in-out;
		}
	}
	
	.model-container {
		width: 100%;
		height: 100vh;
		position: relative;
		background: linear-gradient(to bottom, #F9FCFF, #FFFFFF);
		border-top: 1rpx solid rgba(30, 136, 229, 0.05);
		
		.placeholder-image {
			width: 100%;
			height: 100%;
			object-fit: cover;
			filter: blur(3px);
			opacity: 0.3;
		}
		
		.controls {
			position: absolute;
			right: 30rpx;
			top: 140rpx;
			display: flex;
			flex-direction: column;
			z-index: 5;
			
			.control-btn {
				width: 90rpx;
				height: 90rpx;
				border-radius: 50%;
				background-color: rgba(255, 255, 255, 0.95);
				display: flex;
				justify-content: center;
				align-items: center;
				margin-bottom: 24rpx;
				box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.15);
				transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
				border: 1rpx solid rgba(30, 136, 229, 0.1);
				
				&:active {
					transform: scale(0.92);
					box-shadow: 0 2rpx 8rpx rgba(30, 136, 229, 0.1);
					background-color: rgba(255, 255, 255, 1);
				}
				
				.control-icon {
					font-size: 40rpx;
					color: #1E88E5;
					font-weight: 500;
					transition: transform 0.3s ease;
				}
				
				&.zoom-in .control-icon {
					font-size: 44rpx;
				}
				
				&.zoom-out .control-icon {
					font-size: 44rpx;
				}
				
				&.rotate .control-icon {
					animation: pulse 2s infinite ease-in-out;
				}
				
				&:hover .control-icon {
					transform: scale(1.1);
				}
			}
			
			.rotate {
				background: linear-gradient(135deg, rgba(30, 136, 229, 0.05), rgba(30, 136, 229, 0.15));
				.control-icon {
					color: #1E88E5;
				}
			}
		}
		
		.info-panel {
			position: absolute;
			bottom: 120rpx;
			left: 0;
			width: 100%;
			background-color: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(15px);
			border-radius: 40rpx 40rpx 0 0;
			padding: 30rpx;
			box-sizing: border-box;
			box-shadow: 0 -8rpx 30rpx rgba(30, 136, 229, 0.15);
			transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
			z-index: 8;
			
			&:before {
				content: '';
				position: absolute;
				top: 16rpx;
				left: 50%;
				transform: translateX(-50%);
				width: 80rpx;
				height: 6rpx;
				background-color: rgba(0, 0, 0, 0.1);
				border-radius: 3rpx;
			}
			
			.info-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 20rpx;
				padding-top: 16rpx;
				
				.info-title {
					font-size: 34rpx;
					font-weight: bold;
					color: #333333;
					position: relative;
					padding-left: 24rpx;
					
					&:before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 8rpx;
						height: 32rpx;
						background-color: #1E88E5;
						border-radius: 4rpx;
					}
				}
				
				.toggle-btn {
					font-size: 28rpx;
					color: #1E88E5;
					padding: 10rpx 24rpx;
					background-color: rgba(30, 136, 229, 0.1);
					border-radius: 30rpx;
					transition: all 0.3s ease;
					
					&:active {
						transform: scale(0.95);
						background-color: rgba(30, 136, 229, 0.2);
					}
				}
			}
			
			.info-content {
				animation: fadeIn 0.4s ease;
				transition: all 0.3s ease;
				max-height: 400rpx;
				overflow-y: auto;
				
				.info-item {
					display: flex;
					align-items: center;
					margin-bottom: 16rpx;
					padding: 12rpx 0;
					position: relative;
					
					&:after {
						content: '';
						position: absolute;
						bottom: 0;
						left: 0;
						right: 0;
						height: 1rpx;
						background: linear-gradient(to right, transparent, rgba(30, 136, 229, 0.1), transparent);
					}
					
					.info-label {
						width: 150rpx;
						font-size: 28rpx;
						color: #666666;
						flex-shrink: 0;
					}
					
					.info-value {
						font-size: 28rpx;
						color: #333333;
						font-weight: 500;
					}
				}
				
				.info-desc {
					font-size: 28rpx;
					color: #666666;
					line-height: 1.6;
					margin-top: 20rpx;
					padding: 20rpx 16rpx;
					border-radius: 16rpx;
					background-color: #F9FCFF;
					text-align: justify;
					text-indent: 2em;
				}
			}
		}
	}
	
	.action-bar {
		position: fixed;
		left: 0;
		bottom: 0;
		width: 100%;
		height: 120rpx;
		padding: 0 30rpx 30rpx;
		box-sizing: border-box;
		display: flex;
		justify-content: space-around;
		align-items: center;
		background-color: rgba(255, 255, 255, 0.95);
		backdrop-filter: blur(15px);
		box-shadow: 0 -4rpx 20rpx rgba(30, 136, 229, 0.1);
		z-index: 9;
		border-top: 1rpx solid rgba(30, 136, 229, 0.05);
		padding-bottom: env(safe-area-inset-bottom, 30rpx);
		
		.action-btn {
			height: 80rpx;
			border-radius: 40rpx;
			padding: 0 30rpx;
			display: flex;
			justify-content: center;
			align-items: center;
			font-size: 28rpx;
			font-weight: 500;
			background-color: #f8f8f8;
			color: #666666;
			border: none;
			transition: all 0.3s ease;
			box-shadow: 0 2rpx 6rpx rgba(0, 0, 0, 0.06);
			
			&:active {
				transform: translateY(-2rpx) scale(0.98);
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
			}
			
			.btn-icon {
				margin-right: 10rpx;
				font-size: 30rpx;
				font-weight: bold;
			}
		}
		
		.download {
			background: linear-gradient(135deg, rgba(30, 136, 229, 0.05), rgba(30, 136, 229, 0.15));
			color: #1E88E5;
			border: 1rpx solid rgba(30, 136, 229, 0.1);
			transition: all 0.3s ease;
			
			.btn-icon {
				animation: float 2s infinite ease-in-out;
			}
			
			&.downloading {
				background: linear-gradient(135deg, rgba(255, 160, 0, 0.1), rgba(255, 160, 0, 0.2));
				color: #FFA000;
				border: 1rpx solid rgba(255, 160, 0, 0.2);
				
				.progress-icon {
					font-size: 24rpx;
					font-weight: bold;
					animation: pulse 1.5s infinite ease-in-out;
				}
				
				&:active {
					transform: none; // 下载时禁用点击效果
				}
			}
		}
		
		.share {
			background: linear-gradient(135deg, rgba(0, 172, 193, 0.05), rgba(0, 172, 193, 0.15));
			color: #00ACC1;
			border: 1rpx solid rgba(0, 172, 193, 0.1);
		}
		
		.ar {
			background: linear-gradient(to right, #1E88E5, #00ACC1);
			color: white;
			box-shadow: 0 4rpx 15rpx rgba(30, 136, 229, 0.25);
			letter-spacing: 1px;
			min-width: 30%;
			
			&:active {
				box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.35);
			}
		}
	}
	
	@keyframes rotate {
		0% {
			transform: rotateX(0deg) rotateY(0deg) rotateZ(0deg);
		}
		100% {
			transform: rotateX(360deg) rotateY(360deg) rotateZ(360deg);
		}
	}
	
	@keyframes fadeIn {
		from {
			opacity: 0;
			transform: translateY(20rpx);
		}
		to {
			opacity: 1;
			transform: translateY(0);
		}
	}
	
	@keyframes pulse {
		0%, 100% {
			transform: scale(1);
			opacity: 1;
		}
		50% {
			transform: scale(1.05);
			opacity: 0.8;
		}
	}
	
	@keyframes float {
		0%, 100% {
			transform: translateY(0);
		}
		50% {
			transform: translateY(-5rpx);
		}
	}
	
	@keyframes breathe {
		0%, 100% {
			opacity: 0.8;
		}
		50% {
			opacity: 0.5;
		}
	}
	
	/* 分享面板样式 */
	.share-panel {
		position: fixed;
		top: 0;
		right: 0;
		bottom: 0;
		left: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 999;
		display: flex;
		flex-direction: column;
		justify-content: flex-end;
		
		.share-content {
			background-color: #fff;
			border-radius: 24rpx 24rpx 0 0;
			padding-top: 30rpx;
			animation: slide-up 0.3s ease-out;
			
			.share-header {
				display: flex;
				justify-content: center;
				align-items: center;
				position: relative;
				padding: 0 30rpx 20rpx;
				
				.share-title {
					font-size: 32rpx;
					font-weight: 500;
					text-align: center;
				}
				
				.close-btn {
					position: absolute;
					right: 30rpx;
					top: 0;
					padding: 10rpx;
				}
			}
			
			.share-options {
				display: flex;
				flex-wrap: wrap;
				justify-content: space-around;
				padding: 30rpx 20rpx 50rpx;
				
				.share-item {
					width: 25%;
					display: flex;
					flex-direction: column;
					align-items: center;
					margin-bottom: 40rpx;
					
					.share-icon {
						width: 100rpx;
						height: 100rpx;
						border-radius: 20rpx;
						margin-bottom: 16rpx;
						display: flex;
						align-items: center;
						justify-content: center;
						background-color: #ffffff;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
						
						image {
							width: 70%;
							height: 70%;
						}
					}
					
					text {
						font-size: 24rpx;
						color: #333;
					}
				}
			}
			
			.share-cancel {
				height: 100rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				font-size: 30rpx;
				color: #333;
				border-top: 1px solid #eee;
			}
		}
	}
	
	/* 海报弹窗样式 */
	.poster-modal {
		position: fixed;
		top: 0;
		right: 0;
		bottom: 0;
		left: 0;
		background-color: rgba(0, 0, 0, 0.8);
		z-index: 999;
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		
		.poster-content {
			width: 80%;
			max-height: 90vh;
			position: relative;
			display: flex;
			flex-direction: column;
			align-items: center;
			
			.close-poster {
				position: absolute;
				right: -60rpx;
				top: -60rpx;
				padding: 20rpx;
			}
			
			.poster-image {
				width: 100%;
				background-color: #fff;
				border-radius: 16rpx;
				overflow: hidden;
				margin-bottom: 30rpx;
				
				image {
					width: 100%;
				}
			}
			
			.poster-actions {
				width: 100%;
				
				.save-btn {
					width: 100%;
					height: 80rpx;
					background: linear-gradient(135deg, #1E88E5, #00ACC1);
					color: #fff;
					border-radius: 40rpx;
					font-size: 30rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.4);
					margin: 0;
					border: none;
				}
			}
		}
	}
	
	/* 动画 */
	@keyframes slide-up {
		0% { transform: translateY(100%); }
		100% { transform: translateY(0); }
	}
</style> 