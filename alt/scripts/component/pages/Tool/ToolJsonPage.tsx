import { loader } from "@monaco-editor/react";
import {
	Alert,
	Box,
	FormControl,
	FormControlLabel,
	FormHelperText,
	FormLabel,
	Radio,
	RadioGroup,
	Stack,
	Typography,
} from "@mui/material";
import { useState } from "react";
import type { JSX } from "react/jsx-runtime";
import { Controller, useForm } from "react-hook-form";
import { CopyButton } from "../../CopyButton";
import { DefaultEditor } from "../../DefaultEditor";
import {
	DescriptionDetail,
	DescriptionList,
	DescriptionTerm,
} from "../../Description";
import { FillSubmitButton } from "../../FillButton";
import { DefaultPage } from "../DefaultPage";

loader.config({
	paths: { vs: "https://cdn.jsdelivr.net/npm/monaco-editor@0.54.0/min/vs" },
});

interface ToolJsonForm {
	input: string;
	kind: string;
}

export function ToolJsonPage(): JSX.Element {
	const {
		control,
		handleSubmit,
		setError,
		formState: { errors },
	} = useForm<ToolJsonForm>({
		defaultValues: { input: "", kind: "" },
		reValidateMode: "onSubmit",
		shouldFocusError: false,
	});
	const [result, setResult] = useState<string | null>(null);

	function processJson({ input, kind }: ToolJsonForm): void {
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
			setError("input", { type: "validate", message: error.message });
		}
	}

	return (
		<DefaultPage>
			<Alert severity="info">本処理はクライアント完結。</Alert>

			<Stack spacing={2}>
				<Box
					component="form"
					onSubmit={(event) => {
						setResult(null);
						return handleSubmit(processJson)(event);
					}}
				>
					<Stack spacing={2}>
						<DescriptionList
							sx={{
								display: "flex",
								flexDirection: "column",
								gap: 2,
								m: 0,
							}}
						>
							<FormControl error={Boolean(errors.input)}>
								<DescriptionTerm>
									<FormLabel id="tool-json-input-label">
										input
									</FormLabel>
								</DescriptionTerm>
								<DescriptionDetail sx={{ m: 0 }}>
									<Controller
										name="input"
										control={control}
										rules={{
											validate: (value) =>
												Boolean(value.trim()) ||
												"未入力です",
										}}
										render={({ field }) => (
											<DefaultEditor
												language="json"
												value={field.value}
												onChange={(value) =>
													field.onChange(value ?? "")
												}
											/>
										)}
									/>
									{errors.input && (
										<FormHelperText role="alert">
											{errors.input.message}
										</FormHelperText>
									)}
								</DescriptionDetail>
							</FormControl>
							<FormControl error={Boolean(errors.kind)}>
								<DescriptionTerm>
									<FormLabel id="tool-json-kind-label">
										type
									</FormLabel>
								</DescriptionTerm>
								<DescriptionDetail sx={{ m: 0 }}>
									<Controller
										name="kind"
										control={control}
										rules={{ required: "未入力です" }}
										render={({ field }) => (
											<RadioGroup
												row
												name="tool_json_kind"
												aria-labelledby="tool-json-kind-label"
												value={field.value}
												onBlur={field.onBlur}
												onChange={(_, value) =>
													field.onChange(value)
												}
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
										)}
									/>
									{errors.kind && (
										<FormHelperText role="alert">
											{errors.kind.message}
										</FormHelperText>
									)}
								</DescriptionDetail>
							</FormControl>
						</DescriptionList>
						<Box>
							<FillSubmitButton>submit</FillSubmitButton>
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
							language="json"
							value={result}
							options={{
								ariaLabel: "結果",
								readOnly: true,
								domReadOnly: true,
							}}
						/>
					</Stack>
				)}
			</Stack>
		</DefaultPage>
	);
}
