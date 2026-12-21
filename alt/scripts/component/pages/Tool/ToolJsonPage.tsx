import { loader } from "@monaco-editor/react";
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
import { type SubmitEvent, useState } from "react";
import type { JSX } from "react/jsx-runtime";
import { CopyButton } from "../../CopyButton";
import { DefaultEditor } from "../../DefaultEditor";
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

	function handleSubmit(event: SubmitEvent<HTMLFormElement>): void {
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

	return (
		<DefaultPage>
			<Alert severity="info">
				本処理はクライアント完結。
			</Alert>

			<Stack spacing={2}>
				<Box component="form" onSubmit={handleSubmit} noValidate>
					<Stack spacing={2}>
						<FormControl error={Boolean(inputError)}>
							<FormLabel id="tool-json-input-label">
								input
							</FormLabel>
								<DefaultEditor
									language="json"
									value={input}
									onChange={(value) => setInput(value ?? "")}

								/>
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
							<CopyButton content={result} />
						</Stack>
							<DefaultEditor
								height="320px"
								language="json"
								value={result}
								options={{
									ariaLabel: "結果",
									readOnly: true,
									domReadOnly: true,
								}}
							/>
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
