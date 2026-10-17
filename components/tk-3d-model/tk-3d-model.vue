<template>
		<canvas type="webgl" id="webgl" class="canvas" @touchstart="touchStart"
			style="border: 1px solid black;" :style="{width:canvasWidth+'rpx',height:canvasHeight+'rpx'}" @touchmove="touchMove" @touchend="touchEnd"
			@touchcancel="touchCancel"/>
</template>

<script>
	import * as THREE from './libs/three.weapp.js'
	import {
		OrbitControls
	} from './jsm/OrbitControls'
	import gLTF from './jsm/GLTFLoader'
	let GLTFLoader = gLTF(THREE)

	//画布和渲染器
	let canvas, renderer
	//初始场景，控制器，摄像机
	let scene = ''
	let controls, camera
	//光源
	let spotLight,directLight,ambientLight
	// 辅助线
	let axesHelper
	// gltf加载器
	let gltfLoader
	// 动画混合器
	let mixer
	let clock = new THREE.Clock()
	// 获取模型中的动画集合
	let animations
	// 定义动画集合中第一个动画
	let selectedAnimation
	// 处理当前动画的action
	let currentAction
	// 原动画索引
	let oldIndex = 0
	// 生命模型
	let model
	
	export default {
		name: "myitem",
		data() {
			return {
				
			};
		},
		props:{
			// canvas宽度，单位为rpx
			canvasWidth:{
				type:Number,
				default:750
			},
			// canvas高度,单位为rpx
			canvasHeight:{
				type:Number,
				default:750
			},
			// 场景默认的背景色
			sceneBackgroundColor:{
				type:String,
				default:'#ff0000'
			},
			// 辅助线
			axesHelperState:{
				type:Boolean,
				default:false
			},
			// 辅助线长度
			axesHelperSize:{
				type:Number,
				default:500
			},
			//摄像机位置
			cameraPosX:{
				type:Number,
				default:0
			},
			cameraPosY:{
				type:Number,
				default:10
			},
			cameraPosZ:{
				type:Number,
				default:10
			},
			//轨道控制器
			orbitControlState:{
				type:Boolean,
				default:true
			},
			orbitControlAutoRotate:{
				type:Boolean,
				default:false
			},
			orbitControlRotateSpeed:{
				type:Number,
				default:2.0
			},
			modelSrc:{
				type:String,
				default:''
			},
			modelAnimationState:{
				type:Boolean,
				default:false
			},
			modelAnimationIndex:{
				type:Number,
				default:0
			},
			modelScaleX:{
				type:Number,
				default:1
			},
			modelScaleY:{
				type:Number,
				default:1
			},
			modelScaleZ:{
				type:Number,
				default:1
			},
			directLightState:{
				type:Boolean,
				default:true
			},
			directLightPosX:{
				type:Number,
				default:0
			},
			directLightPosY:{
				type:Number,
				default:0
			},
			directLightPosZ:{
				type:Number,
				default:10
			},
			directLightColor:{
				type:String,
				default:'#ffffff'
			},
			ambientLightState:{
				type:Boolean,
				default:true
			},
			ambientLightColor:{
				type:String,
				default:'#ffe8c0'
			},
			ambientLightIntensity:{
				type:Number,
				default:3
			},				
			spotLightState:{
				type:Boolean,
				default:false
			},
			spotLightIntensity:{
				type:Number,
				default:3
			},
			spotLightPosX:{
				type:Number,
				default:0
			},
			spotLightPosY:{
				type:Number,
				default:20
			},
			spotLightPosZ:{
				type:Number,
				default:10
			}
		},
		mounted() {
			uni.createSelectorQuery()
				.in(this)
				.select('#webgl')
				.fields({
					node: true,
					size: true
				})
				.exec((res) => {
					console.log(res)
					let canvasId = String(res[0].node.id)
					canvas = THREE.global.registerCanvas(canvasId, res[0].node)
					this.canvasId = canvasId
					//初始化相机
					camera = new THREE.PerspectiveCamera(70, canvas.width / canvas.height, 1, 1000);
					//初始化场景
					scene = new THREE.Scene();
	
					scene.background = new THREE.Color(this.sceneBackgroundColor);
					
					//初始化渲染器
					renderer = new THREE.WebGLRenderer({
						antialias: true
					});

					camera.position.set(this.cameraPosX,this.cameraPosY,this.cameraPosZ);
					
					// 加入直线光
					this.addDirectLight()
					// 加入环境光
					this.addAmbientLight()
					// 加入锥形光
					this.addSpotLight()
					
					//加入模型
					this.loadModel()

					//初始化为轨道控制器
					controls = new OrbitControls(camera, renderer.domElement);
					controls.enabled = this.orbitControlState
					controls.autoRotate = this.orbitControlAutoRotate
					controls.enableDamping = true;
					controls.update();

					//辅助线
					axesHelper = new THREE.AxesHelper(this.axesHelperSize);
					scene.add(axesHelper)
					console.log(axesHelper)

					renderer.setPixelRatio(wx.getSystemInfoSync().pixelRatio);
					renderer.setSize(canvas.width, canvas.height);

					
					this.render()
				})
		},
		methods:{
			// 加入直线光
			addDirectLight(){
				const color = this.directLightColor;
				const intensity = 3;
				directLight = new THREE.DirectionalLight(color, intensity);
				directLight.position.set(this.directLightPosX, this.directLightPosY, this.directLightPosZ);
				scene.add(directLight);
			},
			// 加入环境光
			addAmbientLight(){
				ambientLight = new THREE.AmbientLight(this.ambientLightColor,this.ambientLightIntensity)
				scene.add(ambientLight)
			},
			// 加入锥形光
			addSpotLight() {
				let spotColor = "#ffffff"
				spotLight = new THREE.SpotLight(spotColor,3);
				spotLight.position.set(this.spotLightPosX, this.spotLightPosY, this.spotLightPosZ)
		
				//设置投影显示的像素
				spotLight.shadow.mapSize.width = 1024
				spotLight.shadow.mapSize.height = 1024
				scene.add(spotLight)
			},
			render() {
				canvas.requestAnimationFrame(this.render);
				
				// 判断是否显示axesHelperFlag
				axesHelper.material.visible = this.axesHelperState
				
				// 是否开启轨道控制器
				controls.enabled = this.orbitControlState
				// 是否开启控制器旋转
				controls.autoRotate = this.orbitControlAutoRotate
				//设置控制器旋转速度
				controls.autoRotateSpeed = this.orbitControlRotateSpeed
				
				// 改变scene背景色
				scene.background = new THREE.Color(this.sceneBackgroundColor);
				
				//更新控制器
				controls.update();
				
				//判断是否有动画数据
				if(currentAction){
					// 判断是否开启动画
					if(this.modelAnimationState){
						//如果动画序号有所改变，就先停止当前动画。
						if(oldIndex != this.modelAnimationIndex){
							oldIndex = this.modelAnimationIndex
							currentAction.stop()
						}
						
						//获取动画集合中选定的动画
						selectedAnimation = animations[this.modelAnimationIndex]
						
						// 绑定当前的动画动作
						currentAction = mixer.clipAction(selectedAnimation)
						
						currentAction.play()
						var time = clock.getDelta()
						if (mixer) {
							mixer.update(time)
						}
					}else{
						currentAction.stop()
					}
				}
				
				// 变更直线光
				directLight.visible = this.directLightState
				
				ambientLight.visible = this.ambientLightState
				
				spotLight.visible = this.spotLightState
				
				renderer.render(scene, camera);
			},
			touchStart(e) {
				THREE.global.touchEventHandlerFactory('canvas', 'touchstart')(e)
			},
			touchMove(e) {
				THREE.global.touchEventHandlerFactory('canvas', 'touchmove')(e)
			},
			touchEnd(e) {
				THREE.global.touchEventHandlerFactory('canvas', 'touchend')(e)
			},
			addCube(){
				const geometry = new THREE.BoxBufferGeometry(10, 10, 10);
				const material = new THREE.MeshLambertMaterial({
					color: 0x7777ff
				})
				const cube = new THREE.Mesh(geometry, material);
				cube.position.x = 0
				cube.name = '正方体cube'
				scene.add(cube);
			},
		
			// 加载模型
			loadModel() {
				let that = this
				uni.showLoading({
					title: '模型加载中',
				})
				gltfLoader = new GLTFLoader()
				gltfLoader.load(this.modelSrc,(gltf) => {
						uni.hideLoading({})
						model = gltf.scene
						model.name = 'robot'
						model.scale.set(this.modelScaleX,this.modelScaleY,this.modelScaleZ)
						scene.add(model)
						
						//将模型绑定到动画混合器里面
						mixer = new THREE.AnimationMixer(model)

						// animations为该模型下所有的动画数组
						animations = gltf.animations
						if(animations.length > 0){
							console.log(animations.length)
							
							that.$emit("animations",animations)
							
							//获取动画集合中第一个动画
							selectedAnimation = animations[this.modelAnimationIndex]
							
							// 绑定当前的动画动作
							currentAction = mixer.clipAction(selectedAnimation)
							
							currentAction.play()
						}
						
					})
			},
			
		}
	}
</script>

<style lang="scss">
	.item {
		width: 200rpx;
		height: 200rpx;
		background-color: black;
		color: yellow;
	}
</style>