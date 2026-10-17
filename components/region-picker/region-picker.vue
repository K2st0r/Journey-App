<template>
	<view class="region-picker">
		<!-- 点击蒙层关闭 -->
		<view class="mask" @click="cancel" v-if="visible"></view>
		
		<!-- 选择器主体 -->
		<view class="picker-content" :class="{ 'picker-visible': visible }">
			<!-- 头部操作栏 -->
			<view class="picker-header">
				<view class="cancel-btn" @click="cancel">取消</view>
				<view class="title">选择地区</view>
				<view class="confirm-btn" @click="confirm">确定</view>
			</view>
			
			<!-- 选项卡 -->
			<view class="tabs">
				<view 
					class="tab-item" 
					:class="{ 'active': currentTab === 0 }" 
					@click="switchTab(0)"
				>
					{{ tabs[0] || '请选择' }}
				</view>
				<view 
					class="tab-item" 
					:class="{ 'active': currentTab === 1 }" 
					@click="switchTab(1)"
					v-if="selections[0]"
				>
					{{ tabs[1] || '请选择' }}
				</view>
				<view 
					class="tab-item" 
					:class="{ 'active': currentTab === 2 }" 
					@click="switchTab(2)"
					v-if="selections[1]"
				>
					{{ tabs[2] || '请选择' }}
				</view>
			</view>
			
			<!-- 当前选项内容 -->
			<scroll-view class="options-list" scroll-y>
				<!-- 省级选项 -->
				<block v-if="currentTab === 0">
					<view 
						class="option-item"
						:class="{ 'active': selections[0] === item.value }"
						v-for="(item, index) in regions" 
						:key="index"
						@click="selectOption(item)"
					>
						{{ item.label }}
					</view>
				</block>
				
				<!-- 市级选项 -->
				<block v-if="currentTab === 1 && selections[0]">
					<view 
						class="option-item"
						:class="{ 'active': selections[1] === item.value }"
						v-for="(item, index) in getCityOptions()" 
						:key="index"
						@click="selectOption(item)"
					>
						{{ item.label }}
					</view>
				</block>
				
				<!-- 区县级选项 -->
				<block v-if="currentTab === 2 && selections[0] && selections[1]">
					<view 
						class="option-item"
						:class="{ 'active': selections[2] === item.value }"
						v-for="(item, index) in getDistrictOptions()" 
						:key="index"
						@click="selectOption(item)"
					>
						{{ item.label }}
					</view>
				</block>
				
				<!-- 无选项时的提示 -->
				<view class="empty-tip" v-if="getCurrentOptions().length === 0">
					暂无选项
				</view>
			</scroll-view>
		</view>
	</view>
</template>

<script>
import regionData from '@/data/regions.js'

export default {
	name: 'RegionPicker',
	props: {
		// 是否显示选择器
		visible: {
			type: Boolean,
			default: false
		},
		// 默认选中的地区
		defaultRegion: {
			type: String,
			default: ''
		}
	},
	data() {
		return {
			// 所有地区数据
			regions: regionData,
			// 当前激活的选项卡
			currentTab: 0,
			// 各级选择的值
			selections: [null, null, null],
			// 各级选择的标签
			tabs: ['请选择', '', ''],
			// 最终选中的完整地区
			selectedRegion: ''
		};
	},
	watch: {
		// 监听visible变化，当显示时初始化数据
		visible(newVal) {
			if (newVal && this.defaultRegion) {
				this.initFromDefault();
			}
		}
	},
	methods: {
		// 从默认地区初始化选择
		initFromDefault() {
			if (!this.defaultRegion) return;
			
			// 如果有默认值，尝试解析并设置
			const parts = this.defaultRegion.split(' ');
			if (parts.length > 0) {
				// 查找省
				const province = this.regions.find(item => item.value === parts[0]);
				if (province) {
					this.selections[0] = province.value;
					this.tabs[0] = province.label;
					
					// 查找市
					if (parts.length > 1 && province.children) {
						const city = province.children.find(item => item.value === parts[1]);
						if (city) {
							this.selections[1] = city.value;
							this.tabs[1] = city.label;
							
							// 查找区县
							if (parts.length > 2 && city.children) {
								const district = city.children.find(item => item.value === parts[2]);
								if (district) {
									this.selections[2] = district.value;
									this.tabs[2] = district.label;
								}
							}
						}
					}
				}
			}
		},
		
		// 切换选项卡
		switchTab(tabIndex) {
			if (tabIndex <= this.getMaxAvailableTab()) {
				this.currentTab = tabIndex;
			}
		},
		
		// 获取当前可用的最大选项卡索引
		getMaxAvailableTab() {
			if (this.selections[1]) return 2;
			if (this.selections[0]) return 1;
			return 0;
		},
		
		// 获取市级选项
		getCityOptions() {
			if (!this.selections[0]) return [];
			const province = this.regions.find(item => item.value === this.selections[0]);
			return province ? province.children : [];
		},
		
		// 获取区县级选项
		getDistrictOptions() {
			if (!this.selections[0] || !this.selections[1]) return [];
			const province = this.regions.find(item => item.value === this.selections[0]);
			if (!province) return [];
			
			const city = province.children.find(item => item.value === this.selections[1]);
			return city ? city.children : [];
		},
		
		// 获取当前选项卡的所有选项
		getCurrentOptions() {
			switch (this.currentTab) {
				case 0:
					return this.regions;
				case 1:
					return this.getCityOptions();
				case 2:
					return this.getDistrictOptions();
				default:
					return [];
			}
		},
		
		// 选中选项
		selectOption(item) {
			// 根据当前选项卡设置选择值
			this.selections[this.currentTab] = item.value;
			this.tabs[this.currentTab] = item.label;
			
			// 清除后续选择
			for (let i = this.currentTab + 1; i < 3; i++) {
				this.selections[i] = null;
				this.tabs[i] = '';
			}
			
			// 如果有下级且不是第三级，自动切换到下一级选项卡
			if (item.children && item.children.length > 0 && this.currentTab < 2) {
				this.currentTab++;
			} else {
				// 没有下级或已经是第三级了，保持在当前选项卡以显示选中状态
				console.log('已选择:', this.currentTab === 2 ? '区县' : (this.currentTab === 1 ? '城市' : '省份'), item.label);
				
				// 强制刷新当前选中状态，确保UI显示对钩
				this.$nextTick(() => {
					// 创建一个临时副本并重新赋值，触发Vue的响应式更新
					let temp = [...this.selections];
					this.selections = temp;
				});
			}
		},
		
		// 检查选项是否已选中
		isSelected(value) {
			// 加强调试
			if (this.currentTab === 2) {
				console.log('区县级选择检查:', value, this.selections[this.currentTab], value === this.selections[this.currentTab]);
			}
			return this.selections[this.currentTab] === value;
		},
		
		// 取消选择
		cancel() {
			this.$emit('cancel');
		},
		
		// 确认选择
		confirm() {
			// 至少要选择到省级
			if (!this.selections[0]) {
				uni.showToast({
					title: '请至少选择省份',
					icon: 'none'
				});
				return;
			}
			
			// 构建完整地区字符串
			let region = this.tabs[0];
			if (this.tabs[1]) region += ' ' + this.tabs[1];
			if (this.tabs[2]) region += ' ' + this.tabs[2];
			
			this.selectedRegion = region;
			this.$emit('confirm', {
				region: region,
				provinceValue: this.selections[0],
				cityValue: this.selections[1],
				districtValue: this.selections[2],
				provinceName: this.tabs[0],
				cityName: this.tabs[1],
				districtName: this.tabs[2]
			});
		},
		
		// 重置选择器
		reset() {
			this.currentTab = 0;
			this.selections = [null, null, null];
			this.tabs = ['请选择', '', ''];
			this.selectedRegion = '';
		}
	}
};
</script>

<style lang="scss">
.region-picker {
	.mask {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 999;
	}
	
	.picker-content {
		position: fixed;
		left: 0;
		bottom: 0;
		width: 100%;
		height: 70vh;
		background-color: #fff;
		border-radius: 24rpx 24rpx 0 0;
		transform: translateY(100%);
		transition: transform 0.3s ease;
		z-index: 1000;
		
		&.picker-visible {
			transform: translateY(0);
		}
	}
	
	.picker-header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 30rpx;
		border-bottom: 1px solid #f5f5f5;
		
		.title {
			font-size: 32rpx;
			font-weight: bold;
			color: #333;
		}
		
		.cancel-btn, .confirm-btn {
			font-size: 28rpx;
			padding: 10rpx;
		}
		
		.cancel-btn {
			color: #999;
		}
		
		.confirm-btn {
			color: #3370ff;
		}
	}
	
	.tabs {
		display: flex;
		padding: 20rpx 30rpx;
		border-bottom: 1px solid #f5f5f5;
		
		.tab-item {
			position: relative;
			padding: 15rpx 20rpx;
			margin-right: 30rpx;
			font-size: 28rpx;
			color: #666;
			
			&.active {
				color: #3370ff;
				font-weight: bold;
				
				&::after {
					content: '';
					position: absolute;
					left: 50%;
					bottom: -20rpx;
					width: 40rpx;
					height: 4rpx;
					background-color: #3370ff;
					transform: translateX(-50%);
				}
			}
		}
	}
	
	.options-list {
		height: calc(70vh - 180rpx);
		padding: 20rpx 0;
		
		.option-item {
			padding: 30rpx;
			font-size: 28rpx;
			color: #333;
			
			&.active {
				color: #3370ff;
				background-color: #f7f8fa;
				font-weight: bold;
				position: relative;
				
				&::after {
					content: "\2713";
					position: absolute;
					right: 30rpx;
					top: 50%;
					transform: translateY(-50%);
					color: #3370ff;
					font-size: 32rpx;
				}
			}
			
			&:active {
				background-color: #f7f8fa;
			}
		}
		
		.empty-tip {
			text-align: center;
			padding: 40rpx 0;
			font-size: 28rpx;
			color: #999;
		}
	}
}
</style> 