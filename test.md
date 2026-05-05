# Markdown 功能完整测试文档

## 一、基础文本格式

| 格式类型      | 示例                  | 效果        |
| :-------- | :------------------ | :-------- |
| **粗体**    | `**文字**` 或 `__文字__` | **文字**    |
| *斜体*      | `*文字*` 或 `_文字_`     | *文字*      |
| ***粗斜体*** | `***文字***`          | ***文字***  |
| ~~删除线~~   | `~~文字~~`            | ~~文字~~    |
| 下划线       | `<u>文字</u>`         | <u>文字</u> |

## 二、标题格式

```markdown
# 一级标题
## 二级标题
### 三级标题
#### 四级标题
##### 五级标题
###### 六级标题
```

## 三、列表格式

### 无序列表

- 项目一
- 项目二
  - 子项目 A
  - 子项目 B
    - 三级项目

### 有序列表

1. 第一项
2. 第二项
3. 第三项
   1. 子项 3.1
   2. 子项 3.2

### 任务列表（GFM）

- [x] 已完成任务 1
- [x] 已完成任务 2
- [ ] 待办任务 3
- [ ] 待办任务 4

## 四、代码块与高亮

支持多种编程语言的语法高亮，代码块右上角有复制按钮。

### Python

```python
def fibonacci(n):
    """计算斐波那契数列"""
    if n <= 1:
        return n
    return fibonacci(n-1) + fibonacci(n-2)

# 测试
for i in range(10):
    print(f"F({i}) = {fibonacci(i)}")
```

### JavaScript

```javascript
// 异步函数示例
const fetchData = async (url) => {
    try {
        const response = await fetch(url);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error:', error);
        throw error;
    }
};
```

### TypeScript

```typescript
interface User {
    id: number;
    name: string;
    email?: string;
}

class UserService {
    private users: User[] = [];

    addUser(user: User): void {
        this.users.push(user);
    }

    getUser(id: number): User | undefined {
        return this.users.find(u => u.id === id);
    }
}
```

### Java

```java
public class HelloWorld {
    public static void main(String[] args) {
        System.out.println("Hello, World!");

        // 计算 1 到 100 的和
        int sum = 0;
        for (int i = 1; i <= 100; i++) {
            sum += i;
        }
        System.out.println("Sum: " + sum);
    }
}
```

### SQL

```sql
-- 查询用户信息
SELECT u.id, u.name, u.email, COUNT(o.id) as order_count
FROM users u
LEFT JOIN orders o ON u.id = o.user_id
WHERE u.status = 'active'
GROUP BY u.id
ORDER BY order_count DESC
LIMIT 10;
```

### Bash

```bash
#!/bin/bash

# 备份脚本
BACKUP_DIR="/backup/$(date +%Y%m%d)"
SOURCE_DIR="/home/user/data"

# 创建备份目录
mkdir -p "$BACKUP_DIR"

# 执行备份
tar -czf "$BACKUP_DIR/backup.tar.gz" -C "$SOURCE_DIR" .

# 清理旧备份（保留7天）
find /backup -type d -mtime +7 -exec rm -rf {} +

echo "Backup completed: $BACKUP_DIR"
```

### JSON

```json
{
    "name": "AI Chat Viewer",
    "version": "1.0.0",
    "description": "通用对话查看器",
    "features": [
        "markdown",
        "latex",
        "code-highlight",
        "mermaid"
    ],
    "repository": {
        "type": "git",
        "url": "https://github.com/example/ai-chat-viewer"
    }
}
```

## 五、数学公式（LaTeX）

### 行内公式

爱因斯坦质能方程：$E = mc^2$

希腊字母：$α + β = γ$，$π ≈ 3.14159$

求和公式：$\sum_{i=1}^{n} x_i = x_1 + x_2 + \cdots + x_n$

### 块级公式

定积分：
$$
\int_{a}^{b} f(x) \, dx = F(b) - F(a)
$$

二次方程求根公式：
$$
x = \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}
$$

矩阵表示：
$$
\mathbf{A} = \begin{bmatrix}
a_{11} & a_{12} & a_{13} \\
a_{21} & a_{22} & a_{23} \\
a_{31} & a_{32} & a_{33}
\end{bmatrix}
$$

## 六、GFM 警告框

> [!NOTE]
> 这是**注意**类型的警告框，用于提供补充信息。

> [!TIP]
> 这是**提示**类型的警告框，用于提供有用的建议。

> [!IMPORTANT]
> 这是**重要**类型的警告框，用于强调关键信息。

> [!WARNING]
> 这是**警告**类型的警告框，用于提醒潜在问题。

> [!CAUTION]
> 这是**危险**类型的警告框，用于警告可能导致严重后果的操作。

## 七、Mermaid 图表

### 流程图

```mermaid
flowchart TD
    A[开始] --> B{判断条件}
    B -->|条件成立| C[执行操作1]
    B -->|条件不成立| D[执行操作2]
    C --> E[结束]
    D --> E
```

### 时序图

```mermaid
sequenceDiagram
    participant U as 用户
    participant A as 应用
    participant S as 服务器

    U->>A: 点击登录按钮
    A->>S: 发送登录请求
    S-->>A: 返回认证结果
    alt 认证成功
        A-->>U: 显示登录成功
    else 认证失败
        A-->>U: 显示错误信息
    end
```

### 甘特图

```mermaid
gantt
    title 项目开发计划
    dateFormat YYYY-MM-DD
    axisFormat %m/%d

    section 设计阶段
    需求分析      :done, des1, 2024-01-01, 7d
    原型设计      :active, des2, after des1, 5d

    section 开发阶段
    前端开发      :dev1, after des2, 14d
    后端开发      :dev2, after des2, 14d

    section 测试阶段
    集成测试      :test1, after dev1, 7d
```

## 八、引用与分隔

### 引用块

> 这是一段引用文字
> 可以包含多行内容
>
> > 这是嵌套引用

### 水平分隔线

---

## 九、链接与图片

| 类型   | 语法                            |
| :--- | :---------------------------- |
| 超链接  | `[链接文字](https://example.com)` |
| 图片   | `![替代文字](图片URL)`              |
| 锚点链接 | `[跳转到公式部分](#五数学公式latex)` |

**实际效果：**

- 超链接：[访问 OpenAI](https://openai.com)
- 锚点链接：[跳转到公式部分](#五数学公式latex)

## 十、表格

### 基础表格

| 功能 | 支持状态 | 备注 |
|------|----------|------|
| Markdown 基础语法 | ✅ 支持 | 完整支持 |
| 数学公式 | ✅ 支持 | KaTeX 渲染 |
| 代码高亮 | ✅ 支持 | highlight.js |
| 任务列表 | ✅ 支持 | GFM 标准 |
| Mermaid 图表 | ✅ 支持 | 流程图、时序图等 |
| GFM 警告框 | ✅ 支持 | 5种类型 |

### 对齐方式

| 左对齐 | 居中对齐 | 右对齐 |
|:-------|:-------:|-------:|
| 左 | 中 | 右 |
| A | B | C |

## 十一、HTML标签支持

- `<br>` 换行
- `<u>下划线</u>` → <u>这是下划线文字</u>
- `<sup>上标</sup>` / `<sub>下标</sub>` → H<sub>2</sub>O，x<sup>2</sup> + y<sup>2</sup> = r<sup>2</sup>
- `<details>` / `<summary>` 折叠面板

<details>
<summary>点击展开详情</summary>

这是折叠面板内的内容，可以包含：
- 列表项
- **粗体文字**
- `行内代码`

</details>

## 十二、脚注

Markdown是一种轻量级标记语言[^1]，由John Gruber和Aaron Swartz创建[^2]。

它的设计目标是实现"易读易写"，并且可以转换为有效的HTML。

[^1]: Markdown是一种轻量级标记语言，创于2004年。
[^2]: John Gruber是Daring Fireball的作者，Aaron Swartz是Reddit的联合创始人之一。

## 十三、Emoji 支持

直接输入的 Emoji：�� ✨ �� �� �� �� �� ��

## 十四、转义字符

使用 `\` 转义特殊符号：

- `\*`不是斜体\*
- `\#` 不是标题
- `\`` 不是代码

---

**备注**：实际渲染效果取决于您所使用的客户端或平台对Markdown及扩展语法的支持程度。