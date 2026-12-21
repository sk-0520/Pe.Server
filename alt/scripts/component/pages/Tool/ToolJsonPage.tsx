import Editor, { loader } from "@monaco-editor/react";
import {
	Alert,
	Box,
	Button,
	FormControl,
	FormControlLabel,
	FormHelperText,
	FormLabel,
	Radio,
	RadioGroup,
	Stack,
	Typography,
} from "@mui/material";
import { type FormEvent, useState } from "react";
import type { JSX } from "react/jsx-runtime";
import { copyText } from "../../../core/clipboard";
import { DefaultPage } from "../DefaultPage";

loader.config({
	paths: { vs: "https://cdn.jsdelivr.net/npm/monaco-editor@0.54.0/min/vs" },
});

export function ToolJsonPage(): JSX.Element {
	const [input, setInput] = useState("");
	const [kind, setKind] = useState("");
	const [inputError, setInputError] = useState("");
	const [kindError, setKindError] = useState("");
	const [result, setResult] = useState<string | null>(null);
	const [copyMessage, setCopyMessage] = useState("");
	const [copyError, setCopyError] = useState("");

	function submit(event: FormEvent<HTMLFormElement>): void {
		event.preventDefault();
		setResult(null);
		setCopyMessage("");
		setCopyError("");
		setInputError(input.trim() ? "" : "未入力です");
		setKindError(kind ? "" : "未入力です");
		if (!input.trim() || !kind) {
			return;
		}

		try {
			const value: unknown = JSON.parse(input);
			setResult(
				JSON.stringify(value, null, kind === "format" ? 4 : undefined),
			);
		} catch (error) {
			if (
				!(error instanceof SyntaxError) &&
				!(error instanceof RangeError)
			) {
				throw error;
			}
			setInputError(error.message);
		}
	}

	async function copyResult(): Promise<void> {
		if (result === null) {
			return;
		}
		setCopyMessage("");
		setCopyError("");
		try {
			await copyText(result);
			setCopyMessage("コピーしました");
		} catch (error) {
			setCopyError(
				error instanceof Error ? error.message : "コピーに失敗しました",
			);
		}
	}

	return (
		<DefaultPage>
			<Stack spacing={2}>
				<Typography>
					JSON処理はブラウザー内で行います。入力内容はサーバーへ送信しません。
				</Typography>
				<Box component="form" onSubmit={submit} noValidate>
					<Stack spacing={2}>
						<FormControl error={Boolean(inputError)}>
							<FormLabel id="tool-json-input-label">
								input
							</FormLabel>
							<Box sx={{ border: 1, borderColor: "divider" }}>
								<Editor
									height="320px"
									language="json"
									value={input}
									onChange={(value) => setInput(value ?? "")}
									loading="エディターを読み込み中..."
									options={{
										ariaLabel: "input",
										automaticLayout: true,
										minimap: { enabled: false },
										scrollBeyondLastLine: false,
										tabSize: 4,
									}}
								/>
							</Box>
							{inputError && (
								<FormHelperText role="alert">
									{inputError}
								</FormHelperText>
							)}
						</FormControl>
						<FormControl error={Boolean(kindError)}>
							<FormLabel id="tool-json-kind-label">
								type
							</FormLabel>
							<RadioGroup
								row
								name="tool_json_kind"
								aria-labelledby="tool-json-kind-label"
								value={kind}
								onChange={(_, value) => setKind(value)}
							>
								<FormControlLabel
									value="format"
									control={<Radio />}
									label="整形"
								/>
								<FormControlLabel
									value="minify"
									control={<Radio />}
									label="ちっちゃくする"
								/>
							</RadioGroup>
							{kindError && (
								<FormHelperText role="alert">
									{kindError}
								</FormHelperText>
							)}
						</FormControl>
						<Box>
							<Button type="submit" variant="contained">
								submit
							</Button>
						</Box>
					</Stack>
				</Box>
				{result !== null && (
					<Stack spacing={1}>
						<Stack
							direction="row"
							spacing={1}
							sx={{ alignItems: "center" }}
						>
							<Typography component="h2" variant="h6">
								結果
							</Typography>
							<Button type="button" onClick={copyResult}>
								コピー
							</Button>
						</Stack>
						<Box sx={{ border: 1, borderColor: "divider" }}>
							<Editor
								height="320px"
								language="json"
								value={result}
								loading="エディターを読み込み中..."
								options={{
									ariaLabel: "結果",
									automaticLayout: true,
									minimap: { enabled: false },
									scrollBeyondLastLine: false,
									readOnly: true,
									domReadOnly: true,
									wordWrap: "on",
								}}
							/>
						</Box>
						{copyMessage && (
							<Alert severity="success">{copyMessage}</Alert>
						)}
						{copyError && (
							<Alert severity="error">{copyError}</Alert>
						)}
					</Stack>
				)}
			</Stack>
		</DefaultPage>
	);
}
