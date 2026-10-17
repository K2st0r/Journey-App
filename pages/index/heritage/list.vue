<template>
	<view class="heritage-list-page" @touchstart="handleTouchStart" @touchmove="handleTouchMove" @touchend="handleTouchEnd">
		<!-- 滑动指示器 -->
		<view class="swipe-indicator right" v-if="showSwipeIndicator">
			<view class="indicator-arrow">→</view>
			<view class="indicator-text">滑动切换到文化活动</view>
		</view>
		
		<!-- 顶部导航栏 -->
		<view class="status-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="status-bar-content">
				<view class="back-btn" @click="goBack">
					<uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
				</view>
				<view class="center-container">
					<view class="tab-switcher">
						<view class="tab active">文化遗产</view>
						<view class="tab" @tap="switchToActivities">文化活动</view>
					</view>
					<view class="tab-hint">点击切换到文化活动页面</view>
				</view>
			</view>
		</view>
		
		<view class="header-bg"></view>
		
		<view class="content-container">
			<view class="search-container">
				<view class="search-box" :class="{ 'focused': searchFocused }">
					<text class="search-icon">🔍</text>
					<input v-model="searchText" type="text" placeholder="搜索文物名称、朝代" confirm-type="search" class="search-input" @focus="onSearchFocus" @blur="onSearchBlur" @confirm="searchHeritages" />
					<text v-if="searchText" class="clear-icon" @click="clearSearch">✕</text>
				</view>
			</view>
			
			<view class="filter-container">
				<scroll-view class="filter-scroll" scroll-x :show-scrollbar="false" enhanced>
					<view class="filter-tabs">
						<view 
							v-for="(category, index) in categories" 
							:key="index"
							class="filter-tab"
							:class="{ 'active': currentCategory === category.name }"
							@click="setCategory(category.name)"
						>
							<text class="tab-text">{{ category.name }}</text>
						</view>
					</view>
				</scroll-view>
			</view>
			
			<scroll-view 
				scroll-y 
				class="heritage-list-scroll"
				@scrolltolower="onLoadMore"
				@scroll="onScroll"
                enhanced
                :enable-passive="true"
                :bounces="false"
                lower-threshold="150"
			>
				<view class="loading-container" v-if="isLoading">
					<view class="skeleton-item" v-for="i in 3" :key="i">
						<view class="skeleton-image skeleton-shine"></view>
						<view class="skeleton-content">
							<view class="skeleton-title skeleton-shine"></view>
							<view class="skeleton-text skeleton-shine"></view>
							<view class="skeleton-text skeleton-shine short"></view>
						</view>
					</view>
				</view>
				
				<view class="empty-state" v-else-if="filteredHeritageList.length === 0">
					<view class="empty-icon">📜</view>
					<view class="empty-text">没有找到相关文物</view>
					<view class="empty-tip">请尝试更换关键词或分类</view>
				</view>
				
				<view class="heritage-list" v-else>
					<view 
						class="heritage-item" 
						v-for="(item, index) in filteredHeritageList" 
						:key="item.id"
						@click="goToDetail(item.id)"
						:style="{'animation-delay': Math.min(index, 5) * 0.05 + 's'}"
					>
						<view class="item-image-container">
							<image :src="item.image" mode="aspectFill" class="item-image" />
							<view class="item-overlay"></view>
							<view class="item-badge" v-if="item.isNew">新增</view>
						</view>
						<view class="item-content">
							<view class="item-title-row">
								<text class="item-title">{{item.name}}</text>
							</view>
							<view class="item-period">{{item.period}}</view>
							<view class="item-location">
								<text class="location-icon">📍</text>
								<text class="location-text">{{item.location}}</text>
							</view>
						</view>
					</view>
					
					<view class="list-end-text" v-if="noMoreData">— 没有更多数据 —</view>
					<view class="loading-more" v-else-if="isLoadingMore">加载中...</view>
				</view>
                
                <!-- 底部安全区域，防止内容被遮挡 -->
                <view class="safe-area-bottom"></view>
			</scroll-view>
		</view>
		
		<view class="back-to-top" v-if="showBackToTop" @click="scrollToTop">
			<text class="top-icon">↑</text>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'
	
	export default {
		data() {
			return {
				statusBarHeight: 0, // 添加状态栏高度变量
				heritageData: [],
				allLoadedData: [],
				currentCategory: '全部',
				searchText: '',
				searchFocused: false,
				isLoading: true,
				isLoadingMore: false,
				noMoreData: false,
				showBackToTop: false,
				scrollTop: 0,
				itemsPerPage: 10,
				currentPage: 1,
				backRipple: false,
				lastLoadMoreTime: 0,
				categories: [
					{ id: 0, name: '全部', count: 0 }
				],
				categoryId: 0, // 当前选中的分类ID
				apiError: null,  // API错误信息
				touchStartX: 0,  // 触摸开始位置X坐标
				touchEndX: 0,     // 触摸结束位置X坐标
				currentTouchX: 0, // 当前触摸位置X坐标
				showSwipeIndicator: false, // 是否显示滑动指示器
				swipeThreshold: 50, // 滑动阈值，超过此值显示指示器
				isAnimating: false // 是否正在执行动画
			}
		},
		onLoad() {
			// 获取状态栏高度
			this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
			


			this.initData();
		},
		computed: {
			filteredHeritageList() {
				// 搜索筛选
				return this.heritageData.filter(item => {
					// 搜索筛选
					const searchMatch = this.searchText === '' || 
						item.name.includes(this.searchText) || 
						(item.period && item.period.includes(this.searchText)) ||
						(item.location && item.location.includes(this.searchText));
						
					return searchMatch;
				});
			}
		},
		methods: {
			// 构建符合heritage表结构的API参数
			buildHeritageApiParams(page = 1) {
				// 基础参数验证和构建
				const params = {};
				
				// 必需参数：page和page_size
				const pageNum = parseInt(page);
				const pageSizeNum = parseInt(this.itemsPerPage);
				
				if (isNaN(pageNum) || pageNum < 1) {
					throw new Error(`无效的页码参数: ${page}`);
				}
				if (isNaN(pageSizeNum) || pageSizeNum < 1 || pageSizeNum > 50) {
					throw new Error(`无效的页面大小参数: ${this.itemsPerPage}`);
				}
				
				params.page = pageNum;
				params.page_size = pageSizeNum;
				
				// 可选参数：category_id (对应heritage表的category_id字段，int(11) DEFAULT NULL)
				if (this.categoryId !== null && this.categoryId !== undefined && this.categoryId !== '') {
					const categoryId = parseInt(this.categoryId);
					// 只有当category_id是有效正整数时才添加，避免传递0或负数
					if (!isNaN(categoryId) && categoryId > 0) {
						params.category_id = categoryId;
					}
				}
				
				// 可选参数：keyword (用于搜索heritage表的name字段，varchar(100))
				if (this.searchText !== null && this.searchText !== undefined) {
					const keyword = String(this.searchText).trim();
					// 确保关键词长度符合数据库字段限制(varchar(100))
					if (keyword.length > 0 && keyword.length <= 100) {
						// 进一步清理keyword，只保留安全字符
						const safeKeyword = keyword
							.replace(/[%_\\]/g, '\\$&') // 转义SQL通配符
							.replace(/[^\u4e00-\u9fa5a-zA-Z0-9\s\-_.]/g, '') // 只保留中文、英文、数字、空格、连字符、下划线、点
							.trim();
						
						if (safeKeyword.length > 0) {
							params.keyword = safeKeyword;
						}
					}
				}
				
				console.log('heritage API参数:', params);
				return params;
			},
			
			async initData() {
				this.isLoading = true;
				try {
					// 加载分类数据
					await this.loadCategories();
					
					// 加载文物列表数据
					await this.loadHeritageList();
				} catch (error) {
					console.error('初始化数据失败:', error);
					this.apiError = error.message || '加载数据失败';
					uni.showToast({
						title: this.apiError,
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 加载分类数据
			async loadCategories() {
				try {
					const response = await api.heritage.getHeritageCategories();
					console.log('分类数据:', response);
					
					if (response.code === 200 || response.code === 0) {
						const categories = response.data?.categories || [];
						// 确保第一个是"全部"分类
						if (categories.length > 0 && categories[0].name === '全部') {
							this.categories = categories;
					} else {
							// 如果返回的数据中没有"全部"分类，手动添加
							this.categories = [
								{ id: 0, name: '全部', count: 0 },
								...categories
							];
						}
						console.log('处理后的分类数据:', this.categories);
					} else {
						throw new Error(response.message || '获取分类数据失败');
					}
				} catch (error) {
					console.error('加载分类失败:', error);
					throw error;
				}
			},
			
			// 加载文物列表数据
			async loadHeritageList(page = 1) {
				// 将params定义在方法级别作用域，确保catch块可以访问
				let params = {};
				
				try {
					// 使用专用的参数构建方法，确保与heritage表结构完全兼容
					params = this.buildHeritageApiParams(page);
					
					let response;
					
					try {
						response = await api.heritage.getHeritageList(params);
					} catch (apiError) {
						// 如果出现SQL参数错误，尝试不同的参数组合
						if (apiError.message && apiError.message.includes('SQLSTATE[HY093]')) {
							console.warn('标准API调用失败，尝试备用参数策略');
							
							// 显示用户提示
							uni.showToast({
								title: '正在尝试其他搜索方式...',
								icon: 'loading',
								duration: 1500,
								mask: true
							});
							
							// 策略1: 如果有搜索关键词，尝试只传递基础参数
							if (params.keyword) {
								console.log('使用前端过滤方案');
								const fallbackParams = {
									page: params.page,
									page_size: Math.max(params.page_size, 50) // 获取更多数据以便前端过滤
								};
								response = await api.heritage.getHeritageList(fallbackParams);
								
								// 如果基础调用成功，在前端过滤结果
								if (response && response.data && response.data.heritages) {
									const originalKeyword = this.searchText.trim().toLowerCase();
									
									const filteredHeritages = response.data.heritages.filter(item => {
										if (!item.name) return false;
										const itemName = item.name.toLowerCase();
										return itemName.includes(originalKeyword) || 
											   itemName.indexOf(originalKeyword) !== -1;
									});
									
									response.data.heritages = filteredHeritages;
									
									// 调整分页信息
									if (response.data.pagination) {
										response.data.pagination.total = filteredHeritages.length;
										response.data.pagination.total_pages = Math.ceil(filteredHeritages.length / params.page_size);
									}
									
									// 显示成功使用备用方案的提示
									setTimeout(() => {
										uni.showToast({
											title: `找到${filteredHeritages.length}个结果`,
											icon: 'success',
											duration: 1000
										});
									}, 100);
								}
							} else {
								throw apiError; // 重新抛出原错误
							}
						} else {
							throw apiError; // 重新抛出原错误
						}
					}
					console.log('文物列表数据:', response);
					
					if (response.code === 200 || response.code === 0) {
						const heritages = response.data?.heritages || [];
						const pagination = response.data?.pagination || {};
					
						// 处理文物数据
						const processedHeritages = heritages.map(item => {
							// 处理图片URL
							const image = api.heritage.getImageUrl(item.image);
							
						return {
							...item,
								image: image,
								isFavorite: !!item.is_favorite, // 转换为布尔值
								isNew: !!item.is_new // 转换为布尔值
							};
					});
					
						// 更新数据
						if (page === 1) {
							// 第一页直接替换数据
							this.heritageData = processedHeritages;
							this.allLoadedData = processedHeritages;
						} else {
							// 其他页追加数据
							this.heritageData = [...this.heritageData, ...processedHeritages];
							this.allLoadedData = [...this.allLoadedData, ...processedHeritages];
						}
						
						// 更新分页状态
						this.currentPage = page;
						this.noMoreData = page >= pagination.total_pages || heritages.length < this.itemsPerPage;
					} else {
						throw new Error(response.message || '获取文物列表失败');
					}
				} catch (error) {
					console.error('加载文物列表失败:', error);
					
					// 安全地记录参数信息，确保params存在
					try {
						if (params && typeof params === 'object') {
							console.error('请求参数详情:', JSON.stringify(params, null, 2));
							
							// 提供更详细的错误信息
							if (error.code === 500 && error.message && error.message.includes('SQLSTATE')) {
								console.error('数据库SQL错误，可能的原因：');
								console.error('- category_id类型:', typeof params.category_id, '值:', params.category_id);
								console.error('- page类型:', typeof params.page, '值:', params.page);
								console.error('- page_size类型:', typeof params.page_size, '值:', params.page_size);
								if (params.keyword) {
									console.error('- keyword类型:', typeof params.keyword, '值:', params.keyword);
								}
							}
						} else {
							console.error('请求参数未定义或无效');
						}
					} catch (logError) {
						console.error('参数日志记录失败:', logError);
					}
					
					// 提供用户友好的错误信息
					if (error.code === 500 && error.message && error.message.includes('SQLSTATE')) {
						throw new Error('数据库查询错误，请检查搜索条件');
					}
					throw error;
				}
			},
			
			async onLoadMore() {
                // 防止频繁触发加载更多
                const now = Date.now();
                if (this.isLoadingMore || this.noMoreData || now - this.lastLoadMoreTime < 500) return;
				
                this.lastLoadMoreTime = now;
				this.isLoadingMore = true;
				
				try {
					// 加载下一页数据
					await this.loadHeritageList(this.currentPage + 1);
				} catch (error) {
					console.error('加载更多失败:', error);
					uni.showToast({
						title: error.message || '加载更多失败',
						icon: 'none'
					});
				} finally {
					this.isLoadingMore = false;
				}
			},
			
			async setCategory(categoryName) {
				// 查找分类ID
				const category = this.categories.find(item => item.name === categoryName);
				if (!category) return;
				
				// 如果已经是当前分类，不执行操作
				if (this.currentCategory === categoryName) return;
				
				this.currentCategory = categoryName;
				// 确保categoryId始终是数字类型
				this.categoryId = categoryName === '全部' ? 0 : parseInt(category.id) || 0;
				this.currentPage = 1;
				this.noMoreData = false;
				
				// 重新加载数据
				this.isLoading = true;
				try {
					await this.loadHeritageList(1);
				} catch (error) {
					console.error('切换分类失败:', error);
					uni.showToast({
						title: error.message || '切换分类失败',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			goToDetail(id) {
				uni.navigateTo({
					url: `./heritage?id=${id}`
				});
			},
			
			// 返回首页
			goBack() {
				uni.reLaunch({
					url: '/pages/index/index'
				});
			},
			
			onSearchFocus() {
				this.searchFocused = true;
			},
			
			onSearchBlur() {
				this.searchFocused = false;
			},
			
			async clearSearch() {
				if (!this.searchText) return;
				
				this.searchText = '';
				this.currentPage = 1;
				this.isLoading = true;
				
				try {
					await this.loadHeritageList(1);
				} catch (error) {
					console.error('清除搜索失败:', error);
					uni.showToast({
						title: error.message || '清除搜索失败',
						icon: 'none',
						duration: 2000
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			async searchHeritages() {
				// 搜索操作
				console.log('搜索文物:', this.searchText);
				
				this.currentPage = 1;
				this.isLoading = true;
				
				try {
					await this.loadHeritageList(1);
				} catch (error) {
					console.error('搜索失败:', error);
					console.error('错误详情:', JSON.stringify(error, null, 2));
					
					let errorMessage = '搜索失败';
					if (error && error.message) {
						if (error.message.includes('数据库查询错误')) {
							errorMessage = '搜索条件有误，请重试';
						} else {
							errorMessage = error.message;
						}
					}
					
					uni.showToast({
						title: errorMessage,
						icon: 'none',
						duration: 2000
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			onScroll(e) {
				this.scrollTop = e.detail.scrollTop;
				this.showBackToTop = this.scrollTop > 500;
			},
			
			scrollToTop() {
				uni.pageScrollTo({
					scrollTop: 0,
					duration: 300
				});
			},
			
			// 切换到文化活动页面
			switchToActivities() {
				uni.redirectTo({
					url: '/pages/culture/activities',
					success: () => {
						console.log('成功跳转到文化活动页面');
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.showToast({
							title: '页面跳转失败',
							icon: 'none'
						});
					}
				});
			},
			
			// 处理触摸开始事件
			handleTouchStart(e) {
				// 如果正在动画中，不处理触摸事件
				if (this.isAnimating) return;
				
				this.touchStartX = e.touches[0].clientX;
				this.currentTouchX = this.touchStartX;
				this.showSwipeIndicator = false;
			},
			
			// 处理触摸移动事件
			handleTouchMove(e) {
				// 如果正在动画中，不处理触摸事件
				if (this.isAnimating) return;
				
				this.currentTouchX = e.touches[0].clientX;
				
				// 计算滑动距离
				const swipeDistance = this.touchStartX - this.currentTouchX;
				
				// 如果从右向左滑动超过阈值，显示滑动指示器
				if (swipeDistance > this.swipeThreshold) {
					this.showSwipeIndicator = true;
				} else {
					this.showSwipeIndicator = false;
				}
			},
			
			// 处理触摸结束事件
			handleTouchEnd(e) {
				// 如果正在动画中，不处理触摸事件
				if (this.isAnimating) return;
				
				this.touchEndX = e.changedTouches[0].clientX;
				
				// 计算滑动距离
				const swipeDistance = this.touchStartX - this.touchEndX;
				
				// 如果从右向左滑动超过100px，切换到文化活动页面
				if (swipeDistance > 100) {
					this.isAnimating = true;
					this.showSwipeIndicator = false;
					
					// 使用uni.navigateTo直接切换，不再使用DOM操作
					this.switchToActivities();
					setTimeout(() => {
						this.isAnimating = false;
					}, 300);
				} else {
					this.showSwipeIndicator = false;
				}
			}
		}
	}
</script>

<style lang="scss">
.heritage-list-page {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  position: relative;
  background-color: #F9FCFF;
  font-family: "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
  -webkit-overflow-scrolling: touch;
}

.status-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 80px;
  display: flex;
  align-items: center;
  padding: 0;
  z-index: 100;
  background: linear-gradient(135deg, #1E88E5, #3498DB);
  padding-top: var(--status-bar-height);
  box-shadow: 0 4px 20px rgba(30, 136, 229, 0.15);
  will-change: transform;
  justify-content: center; /* 居中对齐内容 */
}

.status-bar-content {
  width: 400px; /* 内容区域宽度为400px */
  display: flex;
  align-items: center;
  padding: 0 20px 10px; /* 内边距为0 20px 10px */
  position: relative;
  height: 100%;
}

.back-btn {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  position: absolute;
  left: 5px;
  z-index: 2;
  transition: transform 0.2s ease;
  
  &:active {
    transform: scale(0.92);
  }
}

.back-icon {
  font-size: 22px;
  font-weight: bold;
  color: #FFFFFF;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
}

.center-container {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.tab-switcher {
  display: flex;
  align-items: center;
  background-color: rgba(255, 255, 255, 0.2);
  border-radius: 36rpx;
  padding: 2rpx;
  transition: background-color 0.3s ease;
  justify-content: center;
  width: auto;
  
  .tab {
    padding: 14rpx 30rpx;
    border-radius: 30rpx;
    color: rgba(255, 255, 255, 0.9);
    font-size: 32rpx;
    transition: all 0.3s ease;
    font-weight: 500;
    line-height: 1.2;
    
    &.active {
      background-color: #fff;
      color: #1E88E5;
      font-weight: 600;
      box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.1);
    }
    
    &:active {
      transform: scale(0.95);
    }
  }
}

.tab-hint {
  font-size: 22rpx;
  margin-top: 12rpx;
  color: rgba(255, 255, 255, 0.8);
  opacity: 0.8;
  padding: 4rpx 16rpx;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 20rpx;
  transform: translateY(2rpx);
}

.page-title-container {
  display: none; /* 隐藏原标题，使用切换标签替代 */
}

.header-bg {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 420rpx;
  background: linear-gradient(135deg, #1E88E5, #00ACC1);
  border-bottom-left-radius: 40rpx;
  border-bottom-right-radius: 40rpx;
  z-index: -1;
  overflow: hidden;
  
  &:before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 15rpx;
    background-image: repeating-linear-gradient(90deg, 
      rgba(255,255,255,0.15) 0px, 
      rgba(255,255,255,0.15) 10px, 
      transparent 10px, 
      transparent 20px);
    z-index: 2;
  }

  &:after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 60%;
    background: radial-gradient(ellipse at top, rgba(255,255,255,0.3) 0%, rgba(255,255,255,0) 70%);
    opacity: 0.7;
  }
}

.content-container {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 0 30rpx;
  padding-top: calc(70px + var(--status-bar-height)); /* 使用动态状态栏高度 */
}

.search-container {
  margin-top: 40rpx;
  margin-bottom: 20rpx;
  position: relative;
  z-index: 3;
}

.search-box {
  display: flex;
  align-items: center;
  background-color: rgba(255, 255, 255, 0.9);
  border-radius: 50rpx;
  padding: 15rpx 25rpx;
  box-shadow: 0 10rpx 30rpx -5rpx rgba(30, 136, 229, 0.15);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  border: 1px solid rgba(255, 255, 255, 0.8);
}

.search-box.focused {
  background-color: #fff;
  box-shadow: 0 15rpx 40rpx -5rpx rgba(30, 136, 229, 0.2);
  transform: translateY(-5rpx);
}

.search-icon {
  margin-right: 15rpx;
  color: #1E88E5;
  font-size: 32rpx;
}

.search-input {
  flex: 1;
  height: 60rpx;
  font-size: 28rpx;
  color: #333;
  
  &::placeholder {
    color: #999;
  }
}

.clear-icon {
  color: #999;
  font-size: 30rpx;
  padding: 10rpx;
  border-radius: 50%;
  height: 24rpx;
  width: 24rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: rgba(0,0,0,0.05);
  transition: all 0.2s ease;
  
  &:active {
    transform: scale(0.85);
    background-color: rgba(0,0,0,0.1);
  }
}

.filter-container {
  margin-bottom: 20rpx;
  position: relative;
  z-index: 2;
}

.filter-scroll {
  width: 100%;
  white-space: nowrap;
  padding: 5rpx 0;
}

.filter-tabs {
  display: inline-flex;
  padding: 10rpx 0;
}

.filter-tab {
  padding: 12rpx 30rpx;
  margin-right: 15rpx;
  background-color: rgba(255, 255, 255, 0.8);
  border-radius: 40rpx;
  transition: transform 0.2s ease, background-color 0.3s ease;
  border: 1px solid rgba(255, 255, 255, 0.6);
  box-shadow: 0 4rpx 10rpx rgba(30, 136, 229, 0.05);
  
  &:first-child {
    margin-left: 4rpx;
  }
  
  &.active {
    background-color: #1E88E5;
    background-image: linear-gradient(to bottom, #1E88E5, #00ACC1);
    border-color: transparent;
    box-shadow: 0 6rpx 15rpx rgba(30, 136, 229, 0.3);
    transform: translateY(-2rpx);
  }
  
  &:active {
    transform: scale(0.95);
  }
}

.tab-text {
  font-size: 26rpx;
  color: #666;
  transition: color 0.3s ease;
}

.filter-tab.active .tab-text {
  color: #fff;
  font-weight: bold;
}

.heritage-list-scroll {
  flex: 1;
  height: calc(100vh - var(--status-bar-height) - 360rpx);
  position: relative;
  z-index: 1;
  -webkit-overflow-scrolling: touch;
}

.loading-container {
  padding: 20rpx 0;
}

.skeleton-item {
  display: flex;
  background-color: rgba(255, 255, 255, 0.8);
  border-radius: 20rpx;
  padding: 20rpx;
  margin-bottom: 20rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.06);
  overflow: hidden;
}

.skeleton-image {
  width: 180rpx;
  height: 180rpx;
  border-radius: 15rpx;
  background-color: #eee;
  flex-shrink: 0;
}

.skeleton-content {
  flex: 1;
  padding-left: 20rpx;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.skeleton-title {
  height: 40rpx;
  width: 60%;
  background-color: #eee;
  margin-bottom: 20rpx;
  border-radius: 8rpx;
}

.skeleton-text {
  height: 30rpx;
  width: 80%;
  background-color: #eee;
  margin-bottom: 15rpx;
  border-radius: 6rpx;
}

.skeleton-text.short {
  width: 40%;
}

.skeleton-shine {
  position: relative;
  overflow: hidden;
}

.skeleton-shine::after {
  content: "";
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
  animation: shimmer 2s infinite;
}

@keyframes shimmer {
  100% {
    left: 100%;
  }
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 120rpx 0;
}

.empty-icon {
  font-size: 100rpx;
  margin-bottom: 30rpx;
  color: rgba(30, 136, 229, 0.2);
}

.empty-text {
  font-size: 34rpx;
  color: #999;
  margin-bottom: 15rpx;
  font-weight: 500;
}

.empty-tip {
  font-size: 26rpx;
  color: #bbb;
  background: rgba(0,0,0,0.03);
  padding: 10rpx 30rpx;
  border-radius: 30rpx;
  margin-top: 10rpx;
}

.heritage-list {
  padding-bottom: 60rpx;
  will-change: transform;
}

.heritage-item {
  display: flex;
  background-color: #fff;
  border-radius: 20rpx;
  padding: 20rpx;
  margin-bottom: 24rpx;
  box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.08);
  animation: fadeIn 0.3s ease forwards;
  opacity: 0;
  transform: translateY(20rpx);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  border: 1px solid rgba(30, 136, 229, 0.05);
  position: relative;
  will-change: transform, opacity;
  
  &:before {
    content: '';
    position: absolute;
    top: 8rpx;
    left: 8rpx;
    right: 8rpx;
    bottom: 8rpx;
    border: 1px dashed rgba(30, 136, 229, 0.08);
    border-radius: 15rpx;
    pointer-events: none;
  }
  
  &:active {
    transform: scale(0.98);
    box-shadow: 0 4rpx 10rpx rgba(30, 136, 229, 0.06);
  }
}

@keyframes fadeIn {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.item-image-container {
  width: 180rpx;
  height: 180rpx;
  border-radius: 15rpx;
  overflow: hidden;
  position: relative;
  flex-shrink: 0;
  box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
}

.item-image {
  width: 100%;
  height: 100%;
  transform: scale(1);
  transition: transform 0.3s ease;
  will-change: transform;
  
  .heritage-item:active & {
    transform: scale(1.05);
  }
}

.item-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(to bottom, transparent 60%, rgba(0, 0, 0, 0.4));
}

.item-badge {
  position: absolute;
  top: 10rpx;
  right: 10rpx;
  background-color: #00ACC1;
  color: #fff;
  font-size: 20rpx;
  padding: 4rpx 14rpx;
  border-radius: 20rpx;
  font-weight: bold;
  box-shadow: 0 4rpx 8rpx rgba(0, 172, 193, 0.3);
}

.item-content {
  flex: 1;
  padding-left: 24rpx;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.item-title-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15rpx;
}

.item-title {
  font-size: 32rpx;
  font-weight: bold;
  color: #333;
  text-shadow: 0 1px 0 rgba(255,255,255,0.8);
}

.item-period {
  font-size: 24rpx;
  color: #1E88E5;
  padding: 6rpx 16rpx;
  background-color: rgba(30, 136, 229, 0.08);
  border-radius: 30rpx;
  display: inline-block;
  margin-bottom: 20rpx;
  border: 1px solid rgba(30, 136, 229, 0.1);
}

.item-location {
  display: flex;
  align-items: center;
  margin-top: auto;
  background-color: rgba(30, 136, 229, 0.03);
  padding: 6rpx 12rpx;
  border-radius: 30rpx;
  align-self: flex-start;
}

.location-icon {
  font-size: 24rpx;
  color: #1E88E5;
  margin-right: 8rpx;
}

.location-text {
  font-size: 24rpx;
  color: #999;
}

.list-end-text {
  text-align: center;
  color: #999;
  font-size: 24rpx;
  padding: 30rpx 0;
  position: relative;
  
  &:before, &:after {
    content: '';
    position: absolute;
    top: 50%;
    width: 15%;
    height: 1px;
    background: rgba(30, 136, 229, 0.1);
  }
  
  &:before {
    left: 20%;
  }
  
  &:after {
    right: 20%;
  }
}

.loading-more {
  text-align: center;
  color: #1E88E5;
  font-size: 24rpx;
  padding: 30rpx 0;
  position: relative;
  
  &:after {
    content: '';
    display: inline-block;
    width: 30rpx;
    height: 30rpx;
    margin-left: 10rpx;
    border: 2rpx solid rgba(30, 136, 229, 0.2);
    border-top: 2rpx solid #1E88E5;
    border-radius: 50%;
    animation: rotate 1s linear infinite;
    vertical-align: middle;
  }
}

@keyframes rotate {
  0% {
    transform: rotate(0deg);
  }
  100% {
    transform: rotate(360deg);
  }
}

.back-to-top {
  position: fixed;
  right: 30rpx;
  bottom: 120rpx;
  width: 80rpx;
  height: 80rpx;
  border-radius: 50%;
  background-color: rgba(255, 255, 255, 0.95);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8rpx 20rpx rgba(30, 136, 229, 0.15);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  z-index: 10;
  border: 1px solid rgba(30, 136, 229, 0.1);
  opacity: 0;
  transform: translateY(20rpx) scale(0.9);
  animation: fadeInUp 0.25s forwards;
  will-change: transform, opacity;
  
  &:active {
    transform: scale(0.9);
    box-shadow: 0 4rpx 10rpx rgba(30, 136, 229, 0.1);
  }
}

@keyframes fadeInUp {
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.top-icon {
  color: #1E88E5;
  font-size: 36rpx;
  font-weight: bold;
}

// 增加滚动条样式
::-webkit-scrollbar {
  width: 0;
  height: 0;
  color: transparent;
}

// 添加底部安全区域样式
.safe-area-bottom {
  height: 60rpx;
}

.swipe-indicator {
  position: fixed;
  top: 50%;
  transform: translateY(-50%);
  background-color: rgba(30, 136, 229, 0.8);
  padding: 20rpx;
  border-radius: 10rpx;
  z-index: 1000;
  display: flex;
  align-items: center;
  animation: fadeIn 0.3s ease;
  box-shadow: 0 4rpx 10rpx rgba(0, 0, 0, 0.2);
  
  &.right {
    right: 20rpx;
  }
  
  .indicator-arrow {
    font-size: 36rpx;
    color: #fff;
    margin-right: 10rpx;
    animation: arrowMove 1s infinite;
  }
  
  .indicator-text {
    font-size: 24rpx;
    color: #fff;
  }
}

@keyframes arrowMove {
  0%, 100% {
    transform: translateX(0);
  }
  50% {
    transform: translateX(10rpx);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}
</style>


