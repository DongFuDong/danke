# 小程序 HBuilderX 编译运行问题排查与修复说明

## 一、问题现象

### 1. 商户端

HBuilderX 编译运行微信小程序时提示：

```txt
node_modules缺少编译器模块，请执行 npm install 后重试
项目 merchant 编译失败
```

### 2. 用户端

用户端在 HBuilderX 中运行到微信开发者工具时，提示无法运行，无法正常拉起微信开发者工具模拟器。

---

## 二、排查结论

### 结论 1：两个项目的 `node_modules` 实际都存在

已验证以下模块都存在：

- `@dcloudio/vite-plugin-uni`
- `@dcloudio/uni-mp-weixin`

并且使用以下两种 Node 环境均可正常构建：

1. 系统 Node.js
2. HBuilderX 自带 Node.js

已验证命令：

```powershell
npm run build:mp-weixin:test
```

以及：

```powershell
D:\HBuilderX.5.05.2026032417\HBuilderX\plugins\node\node.exe .\node_modules\@dcloudio\vite-plugin-uni\bin\uni.js build -p mp-weixin --mode test
```

商户端、用户端都能成功产出：

- `dist/build/mp-weixin`

所以：

> 商户端报的“node_modules 缺少编译器模块”并不是项目真实缺依赖，更像是 HBuilderX 对工程识别或运行上下文的误判。

---

### 结论 2：用户端 HBuilderX 识别的工程根目录是错的

用户端真实 UniApp 工程目录是：

```txt
E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3
```

但 HBuilderX 本地配置中记录的是：

```txt
E:\fudong\online-code\supereggshell-new\frontend\user
```

这个目录只是外层目录，不是真正的 UniApp 工程根目录，它缺少：

- `package.json`
- `manifest.json`
- `pages.json`

因此 HBuilderX 会把它识别成错误项目，导致“无法在微信开发者工具运行”。

---

### 结论 3：微信开发者工具 CLI 是可用的

已验证可以通过命令行打开构建产物目录：

```powershell
D:\微信web开发者工具\cli.bat open --project <dist/build/mp-weixin>
```

因此不是微信开发者工具完全不可用，而是 HBuilderX 到项目目录的连接有问题。

---

## 三、本次已做的修复

### 1. 修正 HBuilderX 的用户端工程映射

修改文件：

`C:\Users\Thinkapd\AppData\Roaming\HBuilder X\extensions\nodeserver\router.json`

#### 修改前

```json
"user": "e:\\fudong\\online-code\\supereggshell-new\\frontend\\user"
```

#### 修改后

```json
"user": "e:\\fudong\\online-code\\supereggshell-new\\frontend\\user\\UniApp Vue3"
```

---

### 2. 修正 HBuilderX 工作区中的用户端项目路径

修改文件：

`C:\Users\Thinkapd\AppData\Roaming\HBuilder X\HBuilder X.ini`

#### 修改前

```ini
projects\2\path=E:/fudong/online-code/supereggshell-new/frontend/user
projects\2\type=64
```

#### 修改后

```ini
projects\2\path=E:/fudong/online-code/supereggshell-new/frontend/user/UniApp Vue3
projects\2\type=32
```

说明：

- `frontend/user` 改为真实 UniApp 工程根目录
- 工程类型同步修正为 UniApp 工程识别类型

---

## 四、当前实际验证结果

### 商户端

可成功构建：

```txt
E:\fudong\online-code\supereggshell-new\frontend\merchant\dist\build\mp-weixin
```

### 用户端

可成功构建：

```txt
E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3\dist\build\mp-weixin
```

所以从项目本身看：

> 商户端和用户端都已经具备“可编译为微信小程序包”的条件。

---

## 五、你现在需要做的操作

### 第一步：完全关闭 HBuilderX

必须完全退出 HBuilderX，再重新打开。

原因：

- `router.json`
- `HBuilder X.ini`

属于 HBuilderX 运行时读取的本地配置，修改后需要重启 HBuilderX 才会重新加载。

---

### 第二步：重新打开正确的两个工程

请在 HBuilderX 中分别打开这两个目录，不要打开错目录：

#### 商户端工程目录

```txt
E:\fudong\online-code\supereggshell-new\frontend\merchant
```

#### 用户端工程目录

```txt
E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3
```

注意：

- 不要打开 `E:\fudong\online-code\supereggshell-new\frontend\user`
- 那只是外层目录，不是真正的 UniApp 工程

---

### 第三步：先在终端中各执行一次安装和构建

#### 商户端

```powershell
cd E:\fudong\online-code\supereggshell-new\frontend\merchant
npm install
npm run build:mp-weixin:test
```

#### 用户端

```powershell
cd "E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3"
npm install
npm run build:mp-weixin:test
```

说明：

- 即使 `node_modules` 已存在，也建议重新执行一次
- 这样可以让 HBuilderX 重新感知依赖完整性

---

### 第四步：在 HBuilderX 中运行到微信开发者工具

分别对两个工程执行：

```txt
运行 -> 运行到小程序模拟器 -> 微信开发者工具
```

---

### 第五步：如果 HBuilderX 仍然偶发误判，先用微信开发者工具直接导入构建产物验证

#### 商户端导入目录

```txt
E:\fudong\online-code\supereggshell-new\frontend\merchant\dist\build\mp-weixin
```

#### 用户端导入目录

```txt
E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3\dist\build\mp-weixin
```

这一步可以验证：

- 是否是 HBuilderX UI 误报
- 还是微信开发者工具本身打不开项目

---

## 六、为什么会出现这个问题

### 商户端

更像是：

- HBuilderX 在某次运行时对项目依赖扫描失败
- 或缓存状态没有更新
- 于是给出了一个泛化提示：“node_modules 缺少编译器模块”

但实际命令行构建成功，说明项目依赖并不是真的缺。

### 用户端

属于典型的工程根目录打开错误：

- 打开了外层目录
- HBuilderX 找不到 UniApp 关键工程文件
- 最终导致不能正常运行到微信开发者工具

---

## 七、推荐的稳定使用方式

后续建议固定这样使用：

### 商户端

工程目录固定为：

```txt
E:\fudong\online-code\supereggshell-new\frontend\merchant
```

### 用户端

工程目录固定为：

```txt
E:\fudong\online-code\supereggshell-new\frontend\user\UniApp Vue3
```

并且优先保证：

1. 先 `npm install`
2. 再 `npm run build:mp-weixin:test`
3. 再用 HBuilderX 运行到微信开发者工具

这样最稳。
