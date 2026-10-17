<template>
	<view class="gender-picker" v-if="show">
		<view class="picker-mask" @tap="cancel" @touchmove.stop.prevent></view>
		<view class="picker-content" :class="{'picker-content-show': animationShow}">
			<view class="picker-header">
				<text class="picker-title">选择性别</text>
				<view class="picker-close" @tap="cancel">
					<text class="close-icon">×</text>
				</view>
			</view>
			<view class="picker-body">
				<view 
					class="gender-item" 
					v-for="(item, index) in genderOptions" 
					:key="index"
					@tap="selectGender(item)"
					:class="{'gender-item-active': selectedIndex === index}"
				>
					<view class="gender-icon" :class="['gender-icon-' + item.value]">
						<text class="gender-symbol" :class="item.icon"></text>
					</view>
					<text class="gender-text">{{item.label}}</text>
					<text v-if="selectedIndex === index" class="gender-selected">✓</text>
				</view>
			</view>
			<view class="picker-footer">
				<view class="confirm-btn" @tap="confirm">确认选择</view>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		name: 'GenderPicker',
		props: {
			show: {
				type: Boolean,
				default: false
			},
			value: {
				type: [Number, String],
				default: 0
			}
		},
		data() {
			return {
				animationShow: false,
				selectedIndex: 0,
				genderOptions: [
					{
						label: '男',
						value: 1,
						icon: 'icon-male'
					},
					{
						label: '女',
						value: 2,
						icon: 'icon-female'
					},
					{
						label: '保密',
						value: 0,
						icon: 'icon-lock'
					}
				]
			}
		},
		watch: {
			show(newVal) {
				if (newVal) {
					// 初始化已选中的性别
					const currentValue = Number(this.value);
					for (let i = 0; i < this.genderOptions.length; i++) {
						if (this.genderOptions[i].value === currentValue) {
							this.selectedIndex = i;
							break;
						}
					}
					
					// 添加动画效果
					setTimeout(() => {
						this.animationShow = true;
					}, 10);
				} else {
					this.animationShow = false;
				}
			}
		},
		methods: {
			selectGender(item) {
				// 找到当前选中项的索引
				for (let i = 0; i < this.genderOptions.length; i++) {
					if (this.genderOptions[i].value === item.value) {
						this.selectedIndex = i;
						break;
					}
				}
			},
			confirm() {
				// 发送选中的性别值
				const selectedGender = this.genderOptions[this.selectedIndex];
				this.$emit('confirm', {
					gender: selectedGender.value,
					genderText: selectedGender.label
				});
				this.cancel();
			},
			cancel() {
				this.animationShow = false;
				
				// 延迟关闭组件，等待动画完成
				setTimeout(() => {
					this.$emit('cancel');
				}, 200);
			}
		}
	}
</script>

<style lang="scss">
	.gender-picker {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		z-index: 999;
		
		.picker-mask {
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			z-index: 1;
		}
		
		.picker-content {
			position: absolute;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #fff;
			border-radius: 20rpx 20rpx 0 0;
			overflow: hidden;
			padding: 0 0 env(safe-area-inset-bottom);
			transform: translateY(100%);
			transition: transform 0.3s ease;
			z-index: 2;
			
			&.picker-content-show {
				transform: translateY(0);
			}
		}
		
		.picker-header {
			height: 100rpx;
			display: flex;
			align-items: center;
			justify-content: center;
			position: relative;
			border-bottom: 1rpx solid #f5f5f5;
			
			.picker-title {
				font-size: 32rpx;
				font-weight: 500;
				color: #333;
			}
			
			.picker-close {
				position: absolute;
				right: 30rpx;
				top: 50%;
				transform: translateY(-50%);
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				
				.close-icon {
					font-size: 40rpx;
					color: #999;
					font-weight: 300;
				}
			}
		}
		
		.picker-body {
			padding: 30rpx;
			
			.gender-item {
				height: 120rpx;
				display: flex;
				align-items: center;
				background-color: #f8f8f8;
				margin-bottom: 20rpx;
				border-radius: 12rpx;
				padding: 0 30rpx;
				position: relative;
				transition: all 0.2s ease;
				
				&:last-child {
					margin-bottom: 0;
				}
				
				&:active {
					opacity: 0.8;
				}
				
				&.gender-item-active {
					background-color: #f0f8ff;
					border: 1rpx solid #4a90e2;
				}
				
				.gender-icon {
					width: 60rpx;
					height: 60rpx;
					border-radius: 50%;
					display: flex;
					align-items: center;
					justify-content: center;
					margin-right: 20rpx;
					font-size: 36rpx;
					
					&.gender-icon-1 {
						background-color: rgba(74, 144, 226, 0.1);
						color: #4a90e2;
					}
					
					&.gender-icon-2 {
						background-color: rgba(255, 107, 107, 0.1);
						color: #ff6b6b;
					}
					
					&.gender-icon-0 {
						background-color: rgba(153, 153, 153, 0.1);
						color: #999;
					}
				}
				
				.gender-text {
					flex: 1;
					font-size: 32rpx;
					color: #333;
					font-weight: 500;
				}
				
				.gender-selected {
					width: 40rpx;
					height: 40rpx;
					border-radius: 50%;
					background-color: #4a90e2;
					color: #fff;
					display: flex;
					align-items: center;
					justify-content: center;
					font-size: 26rpx;
				}
			}
		}
		
		.picker-footer {
			padding: 20rpx 30rpx 40rpx;
			
			.confirm-btn {
				height: 90rpx;
				border-radius: 45rpx;
				background-color: #4a90e2;
				color: #fff;
				display: flex;
				align-items: center;
				justify-content: center;
				font-size: 32rpx;
				font-weight: 500;
				
				&:active {
					opacity: 0.8;
				}
			}
		}
	}
	
	/* 为性别图标添加样式，使用更通用的字符而不是依赖iconfont */
	.icon-male::before {
		content: "♂";
		font-size: 32rpx;
		font-weight: bold;
	}
	
	.icon-female::before {
		content: "♀";
		font-size: 32rpx;
		font-weight: bold;
	}
	
	.icon-lock::before {
		content: "●";
		font-size: 20rpx;
		font-weight: bold;
	}
</style> 